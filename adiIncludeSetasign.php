<?php
require_once('Setasign-functions.php');

/*

*/

global $aryInt;
$aryInt = array(
	"M" => "Monthly",
	"Q" => "Quarterly",
	"S" => "Semi-Annually",
	"A" => "Annually",
	"V" => "(Varies)",
	"O" => "(Other)"
);

$fl_ints = array(
	"M" => array(1, "month"),
	"Q" => array(3, "quarter"),
	"S" => array(6, "six months"),
	"A" => array(12, "year")
);

function AddToArray($ary, $fld='', $dflt='')
{
	if (!is_array($ary)) die("No array.");
	
	if(!$fld > '') die("(no field)");
	
	if(!array_key_exists($fld, $ary)) {
		$ary[$fld] = $dflt;
	}
	
	return $ary;
}

function AddToComments($inp='', $indent=0, $extra=true)
{
	// breaks text down into lines no longer than 128 characters, including
	//	the indention spaces. Each indention is 4 spaces.
	// All cr/lf are converted to '<br>' to allow splitting lines, then
	//  converted to chr(10).
	// blank data or "(n/a)" in input is ignored.
	// appends result to $comments, followed by 1 add'l line feed
	//	if $extra is true.
	
	global $comments;
	
//	if (!isset($comments)) die("No comments global variable.");
	
	if (strlen($inp) == 0) return;
	$tst = strtolower($inp);
	if ($tst == "(n/a)" || $tst == "n/a" || $tst == "na"
	 || $tst == "(none)" || $tst == "none") return;
	
	$add = '';
	$indent = $indent * 4;
	$spaces = str_repeat(" ", $indent);
	$len = 128 - $indent;
	
	$inp = str_replace("<br />", "<br>", $inp);
	$inp = str_replace("<br />", "<br>", $inp);
	$inp = str_replace("/r/n", "<br>", $inp);
	$inp = str_replace("/n", "<br>", $inp);
	$inp = str_replace(chr(10), "<br>", $inp);
	$inp = str_replace("<br><br>", "<br>", $inp);
	$txtary = explode("<br>", $inp);
 
	foreach($txtary as $ln) {
		if (strlen($ln) == 0) {
			$add .= chr(10);
			
		} elseif (strlen($ln) > $len) {
			for ($x = $len; $x > 2; $x--) {
				if (substr($ln, $x, 1) == ' ') {
					break;
				}
			}
			if ($x < 5) $x = $len;
			$add .= $spaces . substr($ln, 0, $x) . chr(10) . $spaces . '  ' 
				. substr($ln, $x) . chr(10);
				
		} else {
			$add .= $spaces . $ln . chr(10);
		}
	} // end of foreach	

	$comments .= $add;
	if ($extra) $comments .= chr(10);
	return;
}

function CreateTextArray($txt) 
{
	// takes a long line with bar delimiters and returns an
	//	array of text lines no more than 120 characters in length.

	$a = explode("|", $txt);
	$lines = array();
	$chars = 0;
	$txt = '';
	$x = 0;
	
	foreach($a as $value) {
		// if new line looks like a sentence, start a new line.
		$value = trim($value);
		$tst = substr($value, -1);
		if ($tst == "." || $tst == ":" || $tst == "?" || $tst == ";") {
			if ($txt > '') {
				if (substr($txt, -2) == ", ") {
					$txt = substr($txt, 0, strlen($txt) -2);
				}
				$lines[$x] = $txt;
				$txt = '';
				$chars = 0;
				$x++;
			}
		}
		
		// if new line > 120 break down that line.
		if (strlen($value) > 120) {
			// if partial line already there, write it.
			if($txt > '') {
				$lines[$x] = $txt;
				$txt = '';
				$chars = 0;
				$x++;
			}
			
			// break down the long line.
			while (strlen($value) > 120) {
				$chunk = GetFirstChunk($value, 120);
				$value = trim(str_ireplace($chunk, "", $value));
				$lines[$x] = trim($chunk);
				$chars = 0;
				$x++;
			}
			// $value will now contain the remainder of the line.
		} // end of new line > 120
		
		if (strlen($value) + $chars > 120 ) {
			$lines[$x] = trim($txt);
			$txt = '';
			$chars = 0;
			$x++;
		}
		$txt .= $value . ', ';
		$chars = $chars + strlen($value) + 2;
	}
	
	// adjusting final line.
	if ($txt > '') {
		$txt = trim($txt);
		$txt = trim($txt, ",");
		$lines[$x] = $txt;
	}
	return $lines;
}

function IsNewConstruction()
{
/* function NewProject() in Approve Order:
	if ($planned == 0 || $completed == 0 
	 || $conveyed == 0 || $planned > $completed 
	 || $conveyed / $completed < .9 || !$turned)
	return true;
*/
	// Does not consider phasing or new/conversion.
	global $data;
	
	$planned = $data['ca_units_planned'];
	$completed = $data['ca_units_completed'];
	$conveyed = $data['ca_units_conveyed'];
	$turned = $data['ca_control_turned_over'] == 'Yes';
			
	if ($planned == 0 || $completed == 0 
	 || $conveyed == 0 || $planned > $completed 
	 || $conveyed / $completed < .9 || !$turned) {
		return true;
	}
	
	return false;
}

function RecentlyConverted()
{
	// Is this a conversion less than 3 years old?
	global $data;
	
	if ($data['ca_const_type'] != 'C') 					return false;
	if (substr($data['ca_const_finished'],0,1) == "(") 	return true;
	
	$converted = $data['ca_const_year_converted'];
	if ($converted == "(n/a)") 		return false;
	if (strlen($converted) != 4) 	return true;
	if (!is_numeric($converted)) 	return true;
	$yrs = date('Y', time());
	$yrs = $yrs - $converted;
	if ($yrs > 3)					return false;
	return true;
}


function OverrideAnswer($now, $code)
{
	return $now;
}

function QuickenBarCode($encodethis='', $ordid='', $fld="")
{
	if (!strlen($encodethis) == 23) {
		trigger_error("Quicken bar code string is invalid: " . $encodethis);
		return 'bad';
	}

	$test = '';
	$digits = $encodethis . '<br><br>';
	
	$let = "q";
	
	$t = chr(204);		// start B
	$digits .= "StartB - 204<br>";
	
	$t .= $let;			// q
	$digits .= $let . " - " . ord($let) . "<br>";
	
	$t .= chr(199); 	// Code C
	$digits .= "CodeC - 199<br>";

	$cksum = 104 + (ord($let) - 32) + (99 * 2);

	$encode = substr($encodethis, 1);
	
	$a = str_split($encode);

	$x = 3;
	for ($i = 0; $i < count($a) - 1; $i++) {
		$s = $a[$i] . $a[$i + 1]; 					// combine 2 numeric characters
		$digits .= $s . " ";
		if ($s == "00") {
			$v = 0;
			$c = chr(207);
			$digits .= "(replaced by 207)<br>";
			
		} else {
			$v = intval($s);						// make an integer
			if ($v > 94) {							// values of 127 - xx are not allowed for font
				$c = chr($v + 100);			
				$digits .= "(replaced by " . ($v + 100) . ")<br>";
			} else {
				$c = chr($v + 32);					// add 32 to get ASCII code, add to string
				$digits .= "(replaced by " . ($v + 32) . ")<br>";
			}
		}
		$cksum = $cksum + ($x * $v);				// add product to check digit sum
		$t .= $c;									// append ASCII code.
		$i++;										// bump for loop by 1;
		$x++;										// bump weight by 1;
	}
	
	// compute check digit.
	$rem = $cksum - (intval($cksum / 103) * 103);
	
	$digits .= "Remainder: " . $rem;
	if ($rem == 0) {
		$rem = 207;
	} elseif ($rem > 94) {
		$rem = $rem + 100;
	} else {
		$rem = $rem + 32;
	}
	$digits .= " (Replaced by " . $rem . ')<br>';
	$t .= chr($rem);								// append check digit
	$t .= chr(206);									// append Stop
	
	$digits .= "Stop - 206";

	$digits .= '<br><br>' . $t . '<br><br>';

//	return $t;
return $digits;
}

function TextAreaAssemble($t='', $wth=80, $noblanklines=true, $calledby="")
{
	// Takes passed text and reassembles into multiple lines
	//   of specified width.  Existing cr/lf are maintained.
	// Noblanks determines if blank lines are to be removed.
	
	if (!$t > '') return '';
	
	$wordcycles = 0;
	$lengthcycles = 0;					

	// be sure cr/lf are there.
	$t = str_replace("\r\n", "\n", $t);
	$t = str_replace("\n\r", "\n", $t);
	$t = str_replace(chr(10), "\n", $t);
	$t = str_replace("\n", "\r\n", $t);
	
	// remove blank lines as specified
	if ($noblanklines) {
		while (strpos($t, "\r\n\r\n") !== false) {
			$t = str_replace("\r\n\r\n", "\r\n", $t);
		}
	}
	
	// create an array of the lines.
	$lines = explode("\r\n", trim($t));
	
	$out = '';
	
	foreach ($lines as $i => $ln) {
		if (!$ln > '') {
			// blank line.
			$out .= "\r\n";
			
		} elseif (mb_strlen($ln) < $wth) {
			// line fits in length specified.  add to output.
			$out .= $ln . "\r\n";
			
		} else {
			// line does not fit in width provided. 
			// new lines must be built word-by-word.
			$words = explode(' ', $ln);
			$wordsline = '';
			foreach ($words as $ii => $word) {
				$wordcycles++;
/* For debugging				
				if ($wordcycles > 50) {
					trigger_error("Too many words. Called by " . $calledby);
					die ("Too many words.");
				}
*/				
				if (!$word > '') $word = ' ';
				$rem = $wth - mb_strlen($wordsline) - 1;
				
				if (mb_strlen($word) > $wth) {
					// this word is longer than the allowed line width
					// it must be broken up and appended separately.
					
					// if only a few spaces left, start a new line.
					if ($rem < 6) {
						$out .= $wordsline . "\r\n";
						$wordsline = '';
						$rem = $wth - 1;
					} else {
						$wordsline .= ' ';
						$rem--;
					}
					while ($word > '') {
						$lengthcycles++;
/* For debugging					
						if ($lengthcycles > 10) {
							trigger_error("Too many lines for a word. Called by " . $calledby);
							die("Too many lines for a word.");
						}	
*/				
						$wordsline .= substr($word, 0, $rem - 1);
						$word = substr($word, $rem - 1);
						if ($word > '') { 
							$out .= $wordsline . "-\r\n";
							$wordsline = "";
							$rem = $wth - 1;
						}
					} // end of while
					
				} elseif (mb_strlen($word) + 1 < $rem) {
					// word with leading space will fit on current line.
					if ($word == ' ') $wordsline .= ' ';
					elseif ($wordsline > '') $wordsline .= ' ' . $word;
					else $wordsline = $word;
					
				} else {
					// word will not fit on current line.
					$out .= $wordsline . "\r\n";
					$wordsline = $word;
				} 
				
			} // end of words foreach
			// write remaining part of line, if any.
			if ($wordsline > '') $out .= $wordsline . "\r\n";
		}
	}
	
	return trim($out);
}

function CreateNCREALTOR($ord, $uid) 
{
	// return "success" or error message.
	
	if ($ord < 1) 		return "Invalid order ID.";
	if ($uid == -1)		return "Invalid user ID.";
	
	$outPath = $_SESSION['sn_report_path'];
	if (!$outPath > '')	return "Invalid output path.";
	
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
	
	$txt = $_SERVER['DOCUMENT_ROOT'];
	if (stripos($txt, "test") !== false) {
		$postUrl = 'https://www.thenewais.com/software/Setasign-save.php';
	} elseif (stripos($txt, "adinew") !== false) {
		$postUrl = 'http://208.6.48.16/software/Setasign-save.php';
	} else {
		$postUrl = 'https://www.resaledocpro.com/software/Setasign-save.php'; 
	}
	
	// Run the data query.
	global $data;
	$data = GetCustomData($ord, $uid);
	if (count($data) == 0) {
		unset($data);
		return "No custom report data found.";
	}
	$data = ReadPrep($data);
	extract($data);

// additional association
	$addl_assn_text = '';
	$addl_assn_msg = '';
	if ($addl_check == "Yes") {
		if ($mstr_check == "No") {
			// load master fields with addl assn fields
			$data['mstr_check'] 		= "Yes";
			$data['ca_master_name'] 	= $addl_assn_name;
			$data['ord_mstr_pmt'] 		= $ord_addl_pmt;
			$data['ord_mstr_int']		= $ord_addl_int;
			$data['mstr_mgmt_company']	= $addl_mgmt_company;
			$data['mstr_mgmt_addr']		= $addl_mgmt_addr;
			$data['mstr_mgmt_csz']		= $addl_mgmt_csz;
			$data['mstr_mgmt_phone']	= $addl_mgmt_phone;
			$data['mstr_mgmt_email']	= $addl_mgmt_email;
			$data['mstr_mgmt_URL']		= $addl_mgmt_URL;
		} else {
			// the two places on the form have already been used. put in comments.
			$data['addl_assn_msg'] = "Additional association appears on cover sheet." . chr(10);
			$txt =  str_pad('Name:', 20) . $ca_addl_assn_name . chr(10);
			$txt .= str_pad('Assessments:', 15) . '$' . $ord_addl_pmt 
				. ' per ' . $ord_addl_int . chr(10);
			$txt .= str_pad('Website:', 19) . $addl_mgmt_URL . chr(10);
			$txt .= 'Managed by: ' . chr(10);
			$txt .= '^' . $addl_mgmt_company . chr(10);
			$txt .= '^' . $addl_mgmt_addr . chr(10);
			$txt .= '^' . $addl_mgmt_csz . chr(10);
			$txt .= '^Phone: ' . $addl_mgmt_phone . chr(10);
			$addl_assn_text = $txt;
		}
	}
	
// maintenance included in assessments
	$ca_maintenance = '';
	$ca_utilities = '';
	$ca_security = '';
	
	if ($ca_maintenance_provided != "(None)") {
		$ca_maintenance = $ca_maintenance_provided;
	}
	if (!$ca_utilities_included != "(None)") {
		$ca_utilities = $ca_utilities_included;
	}
	if ($ca_facilities_security != "(None)" && $ca_facilities_security != "Other") {
		$ca_security = str_replace("|Other", "", $ca_facilities_security);
	}
	if ($ca_utilities_common != "(none)") {
		$ca_utilities_common = str_replace(", ", "|", $ca_utilities_common);
		$ca_utilities_common = str_replace("; ", "|", $ca_utilities_common);
		$ca_utilities_common = str_replace("\n", "|", $ca_utilities_common);
		$ca_utilities .= "|" . $ca_utilities_common;
	}
	for ($x = 0; $x < 19; $x++) {
		${'maint' . $x} = "No";
	}
	
	// go through the list.  If found, make "Yes" then remove from field.
	if ($ca_ins_how_paid == "I" && $ca_type == "C") $maint0 = "Yes";
	$maint1 = "Yes";
	if ($ca_ins_how_paid == "I" && $ca_ins_liability != "N") $maint2 = "Yes";
	$maint3 = "Yes";
	if (strpos($ca_maintenance, "Exteriors of Buildings") !== false) {
		$maint4 = "Yes";
		$ca_maintenance = str_replace("Exteriors of Buildings", "", $ca_maintenance);
	}
	if (strpos($ca_maintenance, "Landscaping") !== false) {
		$maint5 = "Yes";
		$ca_maintenance = str_replace("Yard/Landscaping of Lots", "", $ca_maintenance);
	}	
	if (strpos($ca_utilities, "Trash") !== false) {						
		$maint6 = "Yes";
		$ca_utilities = str_replace("Trash Service", "", $ca_utilities);
	}
	if (strpos($ca_utilities, "Pest Control") !== false) { 				
		$maint7 = "Yes";
		$ca_utilities = str_replace("Pest Control", "", $ca_utilities);
	}
	$maint8 = "Yes";
	if (strpos($ca_utilities, "Street Lights") !== false) {
		$maint9 = "Yes";
		$ca_utilities = str_replace("Street Lights", "", $ca_utilities);
	}
	
// sewer must be done before water
	if (strpos($ca_utilities, "Sewer") !== false) $maint11 = "Yes";

	if (strpos($ca_utilities, "Water (only)") !== false 
	 || strpos($ca_utilities, "Water & Sewer") !== false) {				
		$maint10 = "Yes";
		$ca_utilities = str_replace("Water (only)", "", $ca_utilities);
		$ca_utilities = str_replace("Water & Sewer", "", $ca_utilities);
	}
	if (strpos($ca_maintenance, "Private Roads") !== false) {
		$maint12 = "Yes";
		$ca_maintenance = str_replace("Private Roads", "", $ca_maintenance);
	}
	if (strpos($ca_maintenance, "Parking Areas") !== false) {
		$maint13 = "Yes";
		$ca_maintenance = str_replace("Parking Areas", "", $ca_maintenance);
	}
	if (strpos($ca_maintenance, "Common Areas") !== false) {
		$maint14 = "Yes";
		$ca_maintenance = str_replace("Common Areas", "", $ca_maintenance);
	}	
	if (strpos($ca_utilities, "Cable TV") !== false) {						
		$maint15 = "Yes";
		$ca_utilities = str_replace("Cable TV", "", $ca_utilities);
	}
	if (strpos($ca_utilities, "Internet") !== false) {					
		$maint16 = "Yes";
		$ca_utilities = str_replace("Internet", "", $ca_utilities);
	}
	if (strpos($ca_utilities, "Storm Water/Drainage") !== false) { 				
		$maint17 = "Yes";
		$ca_utilities = str_replace("Storm Water/Drainage", "", $ca_utilities);
	}
	if (strpos($ca_security, "Gate-") !== false) {
		$maint18 = "Yes";
		$ca_security = str_replace("Entry Gate-Staffed", "", $ca_security);
		$ca_security = str_replace("Entry Gate-Unstaffed", "", $ca_security);
	}
	
	for ($x = 0; $x < 19; $x++) {
		$data['maint' . $x] = ${"maint" . $x};
	}
	
	// clean up any remaining items of each type.
	// maintenance
	while(strpos($ca_maintenance, "||") !== false) {
		$ca_maintenance = str_replace("||", "|", $ca_maintenance);
	}
	$ca_maintenance = trim($ca_maintenance, "|");
	
	// utilities
	while(strpos($ca_utilities, "||") !== false) {
		$ca_utilities = str_replace("||", "|", $ca_utilities);
	}
	$ca_utilities = trim($ca_utilities, "|");
	
	// security	
	while(strpos($ca_security, "||") !== false) {
		$ca_security = str_replace("||", "|", $ca_security);
	}
	$ca_security = trim($ca_security, "|");
	
	// items not used in checkboxes are handled below in "other" section.
	
	
// facilities & amenities
	$amenities = "";
	$amenities1 = "";
	$amenities2 = "";
	$amenities3 = "";
	$amenities_check = "No";
	
	if ($ca_facilities_list == "(None)") {
		$amenities1 = "(none)";
	} else {
		$ca_facilities = str_replace("|Other", "", $ca_facilities_list);
		if ($ca_facilities_other == "(none)") $ca_facilities_other = "";
		if ($ca_facilities_other > '') $ca_facilities_other .= "\n";
		$ca_facilities_other .= "A fee may be charged for the use of specific amenities.";
		if ($ca_facilities_other > '') {
			$ca_facilities_other = str_replace("\n", "|", $ca_facilities_other);
			$ca_facilities_other = str_replace(";", "|", $ca_facilities_other);
			$ca_facilities_other = str_replace(":", "|", $ca_facilities_other);
			$ca_facilities_other = str_replace(",", "", $ca_facilities_other);
			while (strpos($ca_facilities_other, "  ") !== false) {
				$ca_facilities_other = str_replace("  ", " ", $ca_facilities_other);
			}
			$ca_facilities .= "|" . $ca_facilities_other;
			$ca_facilities = trim($ca_facilities);
			$ca_facilities = trim($ca_facilities, "|");
			$ca_facilities = trim($ca_facilities);
		}
		if (!$ca_facilities > '') {
			$amenities1 = "(none)";
		} else {
			$amenities_check = "Yes";
			$a = explode("|", $ca_facilities);
			// first line holds around 80 characters
			// second and third are 120 each
			$lines = array("");
			$chars = 0;
			$max = 80;
			$txt = '';
			$x = 0;
			foreach ($a as $v) {
			
				if ($chars + strlen($v) > $max) {
					$lines[$x] = $txt;
					$txt = '';
					$max = 120;
					$chars = 0;
					$x++;
				}
				$c = substr($v,-1);
				if ($c == "." || $c == ":") {
					$txt .= $v . " ";
					$chars = $chars + strlen($v) + 1;
				} else {	
					$txt .= $v . ", ";
					$chars = $chars + strlen($v) + 2;
				}
			}
			if ($txt > '') {
				$txt = trim($txt);
				$txt = trim($txt, ",");
				$lines[$x] = $txt;
			}
			
			if (count($lines) == 1) {
				$amenities1 = $lines[0];
			} elseif (count($lines) == 2) {
				$amenities1 = $lines[0];
				$amenities2 = $lines[1];
			} elseif (count($lines) == 3) {
				$amenities1 = $lines[0];
				$amenities2 = $lines[1];
				$amenities3 = $lines[2];
			} else {
				$amenities1 = $lines[0];
				$amenities2 = $lines[1] . "...";
				$amenities3 = "(Continued on cover sheet.)";

				for ($x=2; $x < count($lines); $x++) {
					$lines[$x] = trim($lines[$x]);
					if ($x == count($lines) -1) $lines[$x] = trim($lines[$x], ",");
					$amenities .= chr(10) . "    " . $lines[$x];
				}
				$amenities = substr($amenities, 1);
				$amenities = trim($amenities, ",");
			}
		} // end of amenities present
	} // end of amenities <> (None)
	
	$data['amenities1'] = $amenities1;
	$data['amenities2'] = $amenities2;
	$data['amenities3'] = $amenities3;
	$data['amenities_check'] = $amenities_check;
	
// Other maintenance & utilities
	// utilities
	
	// load remaining items into "other" fields.
	// other_text1 & other_text2 can hold around 100 characters each
	$utilities = '';
	$maintenance = '';
	$security = '';

	$ca_utilities = trim($ca_utilities);
	$ca_utilities = trim($ca_utilities, ",");
	$ca_utilities = trim($ca_utilities, ";");
	$ca_utilities = trim($ca_utilities);
	if ($ca_utilities == "(None)" || $ca_utilities == "(none)") $ca_utilities = "";
	if ($ca_utilities > '') {
		$utilities =  "Utilities & Services: " . $ca_utilities;
	}	
	
	$ca_maintenance = trim($ca_maintenance);
	$ca_maintenance = trim($ca_maintenance, ",");
	$ca_maintenance = trim($ca_maintenance, ";");
	$ca_maintenance = trim($ca_maintenance);
	if ($ca_maintenance == "(None)" || $ca_maintenance == "(none)") $ca_maintenance = "";
	if ($ca_maintenance > '') {
		$maintenance = "Maintenance of: " . $ca_maintenance;
	}
	
	$ca_security = trim($ca_security);
	$ca_security = trim($ca_security, ",");
	$ca_security = trim($ca_security, ";");
	$ca_security = trim($ca_security);
	if ($ca_security == "(None)" || $ca_security == "(none)") $ca_security = "";
	if ($ca_security > '') {
		$security = "Security: " . $ca_security;
	}
	
	$other_text = "";
	$other_text1 = "";
	$other_text2 = "";
	$other_check1 = "No";
	$other_check2 = "No";

	if (!$security > '' && !$maintenance > '' && !$utilities > '') {
		$other_text1 = "(none)";
		
	} else {
		$other_check1 = "Yes";
		$secr = strlen($security);
		$mntc = strlen($maintenance);
		$util = strlen($utilities);
		$totl = $secr + $mntc + $util;
		if ($totl > 200 ||
			($secr > 50 && $mntc > 50 && $util > 50)) {
			$other_text1 = "See cover sheet.";
		} else {
			if ($util > 100) {
				$other_text1 = str_replace("|", ", ", $maintenance);
				if ($secr > 0) {
					if ($other_text1 > '') $other_text1 .= "; ";
					$other_text1 .= str_replace("|", ", ", $security);
				}
				$maintenance = '';
				$security = '';
				$other_text2 = "Utilities & Services - See cover sheet.";
				
			} elseif ($mntc > 100) {
				$other_text1 = str_replace("|", ", ", $utilities);
				if ($secr > 0) {
					if ($other_text1 > '') $other_text1 .= "; ";
					$other_text1 .= str_replace("|", ", ", $security);
				}
				$utilities = '';
				$security = '';
				$other_text2 = "Maintenance Provided - See cover sheet.";
				
			} elseif ($secr > 100) {
				$other_text1 = str_replace("|", ", ", $utilities);
				if ($mntc > 0) {
					if ($other_text1 > '') $other_text1 .= "; ";
					$other_text1 .= str_replace("|", ", ", $maintenance);
				}
				$utilities = '';
				$maintenance = '';
				$other_text2 = "Security - See cover sheet.";
				
			} else {
				// none are over 100 and 2 will fit on one line.
				if ($mntc + $secr < 100) {
					$other_text1 = str_replace("|", ", ", $utilities);
					$other_text2 = str_replace("|", ", ", $maintenance);
					if ($security > '') {
						if ($other_text2 > '') $other_text2 .= "; ";
						$other_text2 .= str_replace("|", ", ", $security);
					}
					
				} elseif ($util + $mntc < 100) {
					$other_text1 = str_replace("|", ", ", $utilities);
					if ($maintenance > '') {
						if ($other_text1 > '') $other_text1 .= "; ";
						$other_text1 .= str_replace("|", ", ", $maintenance);
					}
					$other_text2 = str_replace("|", ", ", $security);
				} else {
					$other_text1 = str_replace("|", ", ", $utilities);
					if ($security > '') {
						if ($other_text1 > '') $other_text1 .= "; ";
						$other_text1 .= str_replace("|", ", ", $security);
					}
					$other_text2 = str_replace("|", ", ", $maintenance);
				}
				
				$utilities = '';
				$maintenance = '';
				$security = '';
				
			} // end of else none over 100
		} // end of not over 200 and not all 3 over 50.	
	} // end of at least one is not blank.	
	
	if (!$other_text1 > '') {
		$other_text1 = $other_text2;
		$other_text2 = '';
	}
	if ($other_text1 > '' && !$other_text1 == "(none)") $other_check1 = "Yes";
	if ($other_text2 > '') $other_check2 = "Yes";
	
	$data['other_text1'] = $other_text1;
	$data['other_text2'] = $other_text2;
	$data['other_check1'] = $other_check1;
	$data['other_check2'] = $other_check2;
	
	// if any of the 3 are to be printed on the cover page, prepare the lines.
	$txt = $utilities;		
	if (!$txt > '') {
		$utilities = array();
	} else {
		$txt = str_ireplace("Utilities & Services: ", "", $txt);
		$utilities = CreateTextArray($txt);
	}
		
	$txt = $maintenance;		
	if (!$txt > '') {
		$maintenance = array();
	} else {
		$txt = str_ireplace("Maintenance of: ", "", $txt);
		$maintenance = CreateTextArray($txt);
	}
		
	$txt = $security;		
	if (!$txt > '') {
		$security = array();
	} else {
		$txt = str_ireplace("Security: ", "", $txt);
		$security = CreateTextArray($txt);
	}
	
// Special assessments
	$txt = '';
	$special_asmt_text = '';
	$special_asmt_text1 = '';
	$special_asmt_text2 = '';
	
	$txt = "Confirmed Special Assessment: ";
	if ($ca_fin_special_now == "N") $txt .= "(None)";
	else $txt .= "Yes - " . $ca_fin_special_reason;
	
	$txt .= "|  Proposed Special Assessment: ";
	if ($ca_fin_special_planned == "N") $txt .= "(None)";
	else $txt .= "Yes - " . $ca_fin_special_planned_text;
	
	if ($ca_asmt_other_desc > '' && $ca_asmt_other_desc != "(none)" 
	&& $ca_asmt_other_desc != "(None)" && $ca_asmt_other_desc != "na") {
		$txt .= "| Other: " . $ca_asmt_other_desc;
	}
		
	$txt = str_replace("\n", "|", $txt);

	// form has 2 lines.  One will hold about 72, the other about 120.
	$a = explode("|", $txt);
	$txt = "";
	$lines = array();
	$chars = 0;
	$x = 0;
	$max = 72;
	foreach ($a as $value) {
		if ($chars > $max) {
			$lines[$x] = trim($txt);
			$txt = '';
			$max = 120;
			$chars = 0;
			$x++;
		}
		$txt .= "  " . trim($value);
		$chars = $chars + strlen(trim($value)) + 2;
	}
	if ($txt > '') $lines[$x] = trim($txt);
	
	if (count($lines) > 2) {
		$special_asmt_text1 = "(See cover sheet.)";
		$special_asmt_text2 = "";
		$txt = '';
		for ($x=0; $x < count($lines); $x++) {
			$txt .= chr(10) . "    " . $lines[$x];
		}
		$special_asmt_text = substr($txt, 1);
		
	} elseif (count($lines) == 1) {
		$special_asmt_text1 = $lines[0];
		$special_asmt_text2 = "";
		$special_asmt_text = "";
	} else {
		$special_asmt_text1 = $lines[0];
		$special_asmt_text2 = $lines[1];
		$special_asmt_text;
	}
	
	$data['special_asmt_text1'] = $special_asmt_text1;
	$data['special_asmt_text2'] = $special_asmt_text2;
			
	// Judgements and litigation are in one field on one line.
	// Answers are "yes/no/no representation/contact mgmt"
	// Both home and association fit on one line.
	$judgements = '';
	$txt = "Property: ";
	if (!$home_suits_filed > "") $txt .= "(Unknown)";
	if ($home_suits_filed == "N") $txt .= "(None)";
	if ($home_suits_filed == "Y") $txt .= "Litigation";
	if ($home_suits_filed == "U") $txt .= "No representation.";
	
	$txt .= "   Association: ";
	if ($ca_lit_suits_filed == "N" && $ca_lit_judgements == "N") {
		$txt .= "(None)";
	} elseif ($ca_lit_suits_filed == "B" || $ca_lit_dev == "B" || $ca_lit_judgements == "B") {
		$txt .= "(Litigation statement provided with full resale package.)";
	} elseif ($ca_lit_suits_filed == "S" || $ca_lit_dev == "S" || $ca_lit_judgements == "S") {
		$txt .= "(Litigation statement provided with full resale package.)";
	} else {
		if ($ca_lit_judgements == "N") $txt .= "No judgements.";
		else $txt .= "Unsatisfied judgement.";
		if ($ca_lit_suits_filed == "N") {
			$txt .= "  No litigation.";
		} elseif ($ca_lit_suits_filed == "Y" && $ca_lit_dev == "N") {
			$txt .= "  Pending non-developer litigation.";
		} else {
			$txt .= "  Developer litigation.";
		}
	}
	$judgements = $txt;
	$data['judgements'] = $txt;
	
	// transfer fees are in two fields, transfer_fees1 and transfer_fees2. 
	// one is single line with about 50 characters, other is 2-line with about 100 each.
	// field transfer_fees is loaded with tabled info. If not needed, it is cleared
	//	so that it won't print on the cover sheet.
	
	$transfer_fees = '';
	$transfer_fees1 = '';
	$transfer_fees2 = '';
	$transfer_fees3 = '';

	if (!$cam_alias > '') $cam_alias = $cam_name;
	if (!$ord_capital_desc > '') $ord_capital_desc = "Capital Contribution";
	if (!$ord_deposit_desc > '') $ord_deposit_desc = "Deposits";
	if (!$ord_fixed_desc > '') $ord_fixed_desc = "One-Time Payments";
	
	$a = array();
	$a[] = array("Administrative Transfer Fee", $cam_alias, 'ord_admin_xfer_amt');
	$a[] = array("Advance Regular Assessments", "Association", 'ord_asmt_total');
	$a[] = array("Advance Special Assessments", "Association", 'ord_spcl_total');
	$a[] = array("Advance Master Assn. Asmts.", $ca_master_name, 'ord_mstr_total');
	$a[] = array("Advance Parking Fees", "Association", 'ord_park_total');
	$a[] = array($ord_addl_desc, "Association", 'ord_addl_total');
	$a[] = array($ord_other_desc, "Association", 'ord_other_total');
	$a[] = array($ord_capital_desc, "Association", 'ord_capital_amt');
	$a[] = array($ord_deposit_desc, "Association", 'ord_deposit_amt');
	$a[] = array($ord_fixed_desc, "Association", 'ord_fixed_amt');
	$a[] = array("Disclosure/Resale Report", $cam_alias, 'disclosure_cost');
	$txt = ''; 		// for cover sheet
	$txt2 = '';		// for form fields
	$tot = 0;
	$items = array();
	
	foreach ($a as $i => $ary) {
		$amt = $data[$ary[2]];
		$tot = $tot + $amt;
		$amt = number_format($amt, 2);
		if ($data[$ary[2]] > 0) {
			$feetype = substr($ary[0], 0, 35);
			$payto = substr($ary[1], 0, 35);
			$txt .= chr(10) . str_pad($feetype, 36) . str_pad($amt, 10, " ", STR_PAD_LEFT);
			$items[] = $feetype . ": " . $amt; 
		}
		$data[$ary[2]] = $amt;
	}
	$transfer_fees = $txt;
	
	if (count($items) > 0) {
		$lines = array();
		$max = 90;
		$size = 0;
		$txt = '';
//$msg = print_r($items, true) . '<br>';
				
		foreach ($items as $v) {
			if (($size + strlen($v)) > $max) {
				$lines[] = $txt;
				$txt = '';
				$max = 120;
				$size = 0;
			}
			$txt .= $v . "; ";
			$size = $size + strlen($v) + 2;
		}
		if ($txt > '') $lines[] = substr($txt, 0, strlen($txt)-2);

		if (count($lines) > 3) {
			$transfer_fees1 = "(See cover sheet.)";
			foreach ($lines as $line) {
				$transfer_fees .= chr(10) . $line;
			}
			$transfer_fees = substr($transfer_fees, 1);
		} else {
			$transfer_fees1 = $lines[0];
			if (count($lines) > 1) $transfer_fees2 = $lines[1];
			if (count($lines) > 2) $transfer_fees3 = $lines[2];
			$transfer_fees = '';
		}
	} // end of items > 0
		
	$data['transfer_fees1'] = $transfer_fees1;
	$data['transfer_fees2'] = $transfer_fees2;
	$data['transfer_fees3'] = $transfer_fees3;
	
	
	// add any needed heading to comments.
	if ($data['comments'] > '') {
		$data['comments'] = "ASSOCIATION NOTES:" . chr(10) . "    " . $data['comments'];
	}

	// test for fields being too long. if so, add to comments.
	$ary = array();
	$ary[] = array('addl_assn_text', "1. Additional Owners' Association"); 
	$ary[] = array('amenities', 
		'2b: Recreational Amenities Included in Assessments (Continued from below.)');
		
	if (count($utilities) > 0) {
		$utilities_text = "";
		foreach($utilities as $line) {
			$utilities_text .= $line . chr(10);
		}
		$utilities_text = substr($utilities_text, 0, strlen($utilities_text)-1);
		$ary[] = array('utilities_text', '2c: Utilities & Services Included in Assessments', 0);
	}
	
	if (count($maintenance) > 0) {
		$maintenance_text = "";
		foreach($maintenance as $line) {
			$maintenance_text .= $line . chr(10);
		}
		$maintenance_text = substr($maintenance_text, 0, strlen($maintenance_text)-1);
		$ary[] = array('maintenance_text', '2c: Maintenance Included in Assessments');
	}
	
	if (count($security) > 0) {
		$security_text = "";
		foreach($security as $line) {
			$security_text .= $line . chr(10);
		}
		$security_text = substr($security_text, 0, strlen($security_text)-1);
		$ary[] = array('security_text', '2c: Security Services Included in Assessments');
	}
	
	$ary[] = array('special_asmt_text', '3: Special Assessments');
	$ary[] = array('transfer_fees', '5: Transfer Fees');
	
	$txt = '';
	// a '^' is used for addl spaces at beginning of line.
	foreach($ary as $i => $a) {
		if (isset(${$a[0]}) && strlen(${$a[0]}) > 0) {
			$txt .= chr(10) . $a[1] . chr(10);
			$t = str_replace("\n", chr(10), ${$a[0]});
			$t = explode(chr(10), ${$a[0]});
			foreach ($t as $line) {
				$line = trim($line);
				$txt .= "      " . str_replace("^", "    ", $line) . chr(10);
			}
		}
	}
	
	if ($txt > '') {
		if ($data['comments'] > '') $data['comments'] .= chr(10) . chr(10);
		$txt = 'ANSWERS THAT WERE TOO LONG TO FIT ON THE FORM:' . chr(10) . $txt;
		$data['comments'] .= $txt;
	}	
	if (!$data['comments'] > '') $data['comments'] = "(There are no comments for this report.)"; 

	if (stripos($outPath, "draft") !== false) {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customdrafts\\";
	} else {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customforms\\";
	}
	$formPath .= $data['ord_report_form'] . ".pdf";
	
	if (!is_file($formPath)) {
		clearstatcache(true);
		trigger_error("Missing Automated Lender Form: " . $formPath);
		unset($data);
		return "Automated Lender Form not found.";
	}
	clearstatcache(true);

	require_once('SetaPDF/Autoload.php');
	
	$writer = new SetaPDF_Core_Writer_File($outPath);
	$document = SetaPDF_Core_Document::loadByFilename($formPath, $writer);
	
	$formFiller = new SetaPDF_FormFiller($document);
	$fields = $formFiller->getFields();
	
	foreach ($data AS $name => $value) {
		if (isset($fields[$name])) {
			$field = $fields[$name];
/*
From Jan at Setasign:
    if ($field->getAnnotation()->getHiddenFlag()) {
        $field->delete();
    } else {
        $field->flatten();
    }
*/
			if ($field->getAnnotation()->getHiddenFlag()) {
				try {
					$field->delete();
				} catch (Exception $e) {
					trigger_error("Could not delete hidden field " . $name . " from Custom Lender Form "
						. $data['ord_lender_id'] . " for order " . $data['ord_number']);
				}
			} else {			
				try {
				    $field->setValue($value, "WinAnsi");
				} catch (Exception $e) {
					// debug invalid field values for checboxes
					#var_dump($name);
					#var_dump($value);
					#var_dump($field->getButtons());
					#throw $e;
				}
			}
		}
	}
	$fields->flatten();
	$document->save()->finish();
	unset($data);
	return "success";
}

function CreateFL_Estoppel($ord, $uid) 
{
	// return "success" or error message.
	
	if ($ord < 1) 		return "Invalid order ID.";
	if ($uid == -1)		return "Invalid user ID.";
	
	$outPath = $_SESSION['sn_report_path'];
	if (!$outPath > '')	return "Invalid output path.";
	
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
	
	$txt = $_SERVER['DOCUMENT_ROOT'];
	if (stripos($txt, "test") !== false) {
		$postUrl = 'https://www.thenewais.com/software/Setasign-save.php';
	} elseif (stripos($txt, "adinew") !== false) {
		$postUrl = 'http://208.6.48.16/software/Setasign-save.php';
	} else {
		$postUrl = 'https://www.resaledocpro.com/software/Setasign-save.php'; 
	}
	
	// Run the data query.
	$conn2 = ConnectDB();
    $sql = "CALL GetFLData(" . $ord . ", " . $uid . ")";
    $qry = mysqli_query($conn2, $sql);
    if (!$qry) {
        trigger_error("Call to GetFLData failed:\n  " . mysqli_error($conn2));
        mysqli_close($conn2);
        return "Failed to retrieve data.";
    }
    global $data;
    $data = mysqli_fetch_assoc($qry);
    mysqli_free_result($qry);
    // With a CALL, closing then re-opening connection resets cursor.  
    // If it's not done, next query throws an error.
    mysqli_close($conn2);        

//	$data = GetFLData($ord, $uid);
	if (count($data) == 0) {
		unset($data);
		return "No estoppel report data found.";
	}
    $conn2 = ConnectDB();
	global $data; 
    $data = ReadPrep($data);
	
	$oldord = $data['ord_update_for'];
	if ($oldord > '') {
		// get the last delivery date for the original order.
		$x = 0;
		while (!is_numeric(substr($oldord, 0, 1)) || substr($oldord,0,1) == 0) {
			$oldord = substr($oldord, 1);
			$x++;
			if ($x > 10) {
				mysqli_close($conn2);
				unset($data);
				return "Failed getting ord_id from ord_number.";
			}
		}
		$sql = 'SELECT MAX(hist_time) FROM orders_history '
			.	'WHERE hist_ord_id = ' . $oldord . ' AND ('
			.	' hist_action = "Delivered" OR '
			.	' hist_action = "Emailed" OR'
			.	' hist_action = "Picked Up" OR'
			.	' hist_action = "Shipped"';
		$qry = mysqli_query($conn2, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving issue date for original FL Estoppel:\n  "
				. mysqli_error($conn2) . '\n  SQL: ' . $sql . "\n");
			mysqli_close($conn2);
			unset($data);
			return "Could not retrieve issue date of last order.";
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error("No delivery date for original FL Estoppel:\n  "
				. 'SQL: ' . $sql . "\n");
			mysqli_free_result($qry);
			mysqli_close($conn2);
			unset($data);
			return "No delivery date for original order.";
		} else {
			$row = mysqli_fetch_row($qry);
			$dt = date('Y-m-d', strtotime($row[0]));
			mysqli_free_result($qry);
		}
	} else {
		$dt = date('Y-m-d', time());
	}
	mysqli_close($conn2);
	
	if ($data['ord_print'] == 'Y') $days = 35;
	else $days = 30;
	$fl_update_until = date('M j, Y', strtotime($dt . ' + ' . $days . 'Days'));
	
	if (!GoodDate($fl_update_until)) {
		unset($data);
	 	return "Bad last update date.";
	}
		
	// payments coming due in next 30 days.
	$next = $data['fl_asmt_next_due'];
	if (!GoodDate($next)) {
		unset($data);
		return "Bad next assessment due date.";
	}
	
	$a = array();
	$d = array();
	$d[] = array('ord_asmt_pmt', 'ord_asmt_int', "Regular Assessment");
	if ($data['ca_closing_spcl_asmt'] == "Y" && $data['ord_spcl_desc'] == "Special Assessment") {
		// don't include
	} else {
		$d[] = array('ord_spcl_pmt', 'ord_spcl_int', $data['ord_spcl_desc']);
	}
	$d[] = array('ord_mstr_pmt', 'ord_mstr_int', $data['ord_mstr_desc']);
	$d[] = array('ord_addl_pmt', 'ord_addl_int', $data['ord_addl_desc']);
	$d[] = array('ord_park_pmt', 'ord_park_int', $data['ord_park_desc']);
	$d[] = array('ord_other_pmt', 'ord_other_int', $data['ord_other_desc']);
	
	foreach ($d as $i => $a) {
		$d[$i][0] = $data[$a[0]];
		$d[$i][1] = $data[$a[1]];
	}
	// these need to be listed in order, so include due date in array.
	$prt = array();
	if ($data['ord_print'] == 'Y') $limit = 35;
	else $limit = 30;
	$limit = strtotime(date('Y-m-d', time()) . " + " . $limit . " days");
	$next = date('Y-m-01', strtotime(date('Y-m-d', time()) . " + 1 Month"));
	
	// Compute next due for each payment type.
	// Do this twice in case month is short.
	for ($x=1; $x < 3; $x++) {
		$mo = date('n', strtotime($next));
		$yr = date('Y', strtotime($next));
		foreach ($d as $i => $a) {
			if ($a[1] == "M") {
				$d[$i][3] = $next;
				
			} elseif ($a[1] == "A") {
				if ($yr > date('Y', time())) {
					$d[$i][3] = date("Y-m-d", strtotime($yr . "-01-01"));
				} else {
					$d[$i][3] = date("Y-m-d", strtotime($yr + 1 . "-01-01"));
				}
				unset($d[$i]);
				
			} elseif ($a[1] == "S") {
				if ($yr > date("Y", time()) || $mo > 6) {
					$d[$i][3] = date("Y-m-d", strtotime($yr + 1 . "-01-01"));
				} else {
					$d[$i][3] = date("Y-06-01", strtotime($next));
				}
				unset($d[$i]);
				
			} elseif ($a[1] == "Q") {
				if ($yr > date("Y", time()) || $mo > 10) {
					$d[$i][3] = date("Y-m-d", strtotime($yr + 1 . "-01-01"));
				} elseif ($mo > 7) {
					$d[$i][3] = date("Y-m-d", strtotime($yr . "-10-01"));
				} elseif ($mo > 4) {
					$d[$i][3] = date("Y-m-d", strtotime($yr . "-07-01"));
				} else {
					$d[$i][3] = date("Y-m-d", strtotime($yr . "-04-01"));
				}
				unset($d[$i]);
			} else {
				// interval does not apply.
				unset($d[$i]);
			}
		}
		foreach ($d as $i => $a) {
			if (strtotime($a[3]) < $limit) {
				$dt = date('M j, Y', strtotime($a[3]));
				$prt[] = array($dt, $a[2], number_format($a[0], 2));
			}
		}
		$next = date('Y-m-d', strtotime($next . " + 1 month"));
	} // end of counter loop
		
	$txt = '';
	if (count($prt) == 0) {
		$txt = "(none)";
	} elseif (count($prt) == 1) {
		$txt = "$" . $prt[0][2] . " " . $prt[0][1] . ' due ' . $prt[0][0];
	} else {
		foreach ($prt as $i => $ary) {
			$txt .= $ary[0] . '  ' . str_pad($ary[1], 60, ' ') 
				. str_pad($ary[2], 10, " ", STR_PAD_LEFT) . "\n";
		}
	}
	$data['fl_future_pmts'] = $txt;	
	
	// resale fees
	$txt = '';
	$a = array();
	$d = array();
	$d[] = array('ord_asmt_total', 'ord_asmt_num', "Regular assessment advance payment");
	$d[] = array('ord_spcl_total', 'ord_spcl_num', "Special assessment advance payment");
	$d[] = array('ord_mstr_total', 'ord_mstr_num', "Master assessment advance payment");
	$d[] = array('ord_addl_total', 'ord_addl_num', $data['ca_addl_assn_name'] . " advance payment");
	$d[] = array('ord_park_total', 'ord_park_num', "Parking advance payment");
	$d[] = array('ord_other_total', 'ord_other_num', $data['ord_other_desc'] . " advance payment");
	foreach ($d as $i => $a) {
		$d[$i][0] = $data[$a[0]];
		$d[$i][1] = $data[$a[1]];
	}
	
	$a = array();
	foreach($d as $ary) {
		if ($ary[0] > 0) {
			$amt = $ary[0];
			$num = $ary[1];
			$titl = $ary[2];
			$txt = $num . " " . $titl;
			if ($num > 1) $txt .= 's';
			$a[] = array($txt, $amt);
		}
	}
	if ($data['ord_capital_amt'] > 0)	$a[] = array($data['ord_capital_desc'], $data['ord_capital_amt']);
	if ($data['ord_deposit_amt'] > 0)	$a[] = array($data['ord_deposit_desc'], $data['ord_deposit_amt']);
	if ($data['ord_fixed_amt'] > 0)		$a[] = array($data['ord_fixed_desc'], $data['ord_fixed_amt']);
	if ($data['ord_admin_xfer_amt'] > 0) $a[] = array("Administrative Change Fee", $data['ord_admin_xfer_amt']);
	
	$items = count($a);
	if ($items == 0) {
		$data['fl_resale_fees_YN'] = "No";
		$data['fl_resale_fees_type'] = '';
		$data['fl_resale_fees_amt'] = '';
	} else {
		$data['fl_resale_fees_YN'] = "Yes";
		if ($items == 1) {
			$data['fl_resale_fees_type'] = $a[0][0];
			$data['fl_resale_fees_amt'] = number_format($a[0][1], 2);
		} else {
			$amt = 0;
			$txt = '';
			foreach ($a as $t) {
				$txt .= str_pad($t[0], 60) 
					. str_pad(number_format($t[1],2), 10, ' ', STR_PAD_LEFT)
					. "\n";
				$amt = $amt + $t[1];
			}
			$txt .= str_repeat("-", 70) . "\n";
			$txt .= str_pad("Total Due at Closing", 59, ' ')
				. str_pad("$" . number_format($amt, 2),11,' ', STR_PAD_LEFT) . "\n";

			$data['fl_resale_fees_type'] = $txt;
			$data['fl_resale_fees_amt'] = number_format($amt, 2);
		} // end of more than 1 item
	} // end of not zero items
	
	// details of current balance
	$a = array();
	if ($data['ord_asmt_bal'] > 0) 			$a[] = array("Regular Assessment", $data['ord_asmt_bal']);
	if ($data['ord_spcl_bal'] > 0) 			$a[] = array("Special Assessment", $data['ord_spcl_bal']);
	if ($data['ord_mstr_bal'] > 0) 			$a[] = array("Master Assessment", $data['ord_mstr_bal']);
	if ($data['ord_addl_bal'] > 0) 			$a[] = array("Addl Assn Assessment", $data['ord_addl_bal']);
	if ($data['ord_park_bal'] > 0) 			$a[] = array("Parking Fees", $data['ord_park_bal']);
	if ($data['ord_other_bal'] > 0) 		$a[] = array($data['ord_other_desc'], $data['ord_other_bal']);
	if ($data['ord_exit1_amt'] > 0) 		$a[] = array($data['ord_exit1_desc'], $data['ord_exit1_amt']);
	if ($data['ord_exit2_amt'] > 0) 		$a[] = array($data['ord_exit2_desc'], $data['ord_exit2_amt']);
	if ($data['ord_exit3_amt'] > 0) 		$a[] = array($data['ord_exit3_desc'], $data['ord_exit3_amt']);
	if ($data['ord_exit4_amt'] > 0) 		$a[] = array($data['ord_exit4_desc'], $data['ord_exit4_amt']);
	if ($data['ord_fines_bal'] > 0) 		$a[] = array('Rules Violations', $data['ord_fines_bal']);
	if ($data['ord_late_fees_bal'] > 0) 	$a[] = array('Late Fees', $data['ord_late_fees_bal']);
	if ($data['ord_interest_bal'] > 0) 		$a[] = array('Interest', $data['ord_interest_bal']);
	if ($data['ord_demand_fees_bal'] > 0)	$a[] = array('Demand Fees', $data['ord_demand_fees_bal']);
	if ($data['ord_atty_fees_bal'] > 0) 	$a[] = array('Attorney Fees', $data['ord_atty_fees_bal']);
	
	$items = count($a);
	
	if ($items == 0) {
		$data['fl_current_bal_details'] = "(Nothing owed.)";
	} else if ($items == 1) {
		$data['fl_current_bal_details'] = $a[0][0] . ": $" . number_format($a[0][1], 2);
	} else {
		$amt = 0;
		$txt = '';
		$len = strlen("Total Due from Owner");
		foreach ($a as $t) {
			$txt .= str_pad($t[0], 60) 
				. str_pad(number_format($t[1],2), 10, ' ', STR_PAD_LEFT)
				. "\n";
			$amt = $amt + $t[1];
		}
		$txt .= str_repeat("-", 70) . "\n";
		$txt .= str_pad("Total Due from Owner", 59, ' ')
			. str_pad("$" . number_format($amt, 2), 11, ' ', STR_PAD_LEFT) . "\n";

		$data['fl_current_bal_details'] = $txt;
	} // end of item count tests
	
	// create comments field.
	$data['comments'] = '';
	
	// Build size limits array
	$a = array();
	$a[] = array("fl_future_pmts",60,"Itemized List of Fees Coming Due -"); 
	$a[] = array("fl_current_bal_details",60,"Details of Current Balance Due -");
	$a[] = array("fl_resale_fees_type", 60, "Itemized List of Resale Fees - ");
	$a[] = array("home_ccr_text", 80, "Rules Violations Noticed to the Owner - ");
	
	$mytext = $data['fl_master_sub_contact_info'];
	$mytext = str_replace("\r\n", "\n", $mytext);
	$mytext = str_replace("\n\n", "\n", $mytext);
	$data['fl_master_sub_contact_info'] = $mytext;
	
	if ($data['ca_relationship'] == "S") {
		 $a[] = array("fl_master_sub_contact_info",50,"Master Association Contact Information -");
	} else {
		 $a[] = array("fl_master_sub_contact_info",50,"Sub-Association Contact Information -");
	}
	$a[] = array("fl_addl_contact_info",50, "Additional Association Contact Information -");
	
	// apply size limits - all have max of 1 line.
	// other fields should be OK
	$txt = '';
	foreach ($a as $i => $ary) {
		$tst = $data[$ary[0]];
		if (strlen($tst) > $ary[1] || strpos($tst, "\n") !== false) {
			$txt .= $ary[2] . chr(10);
			$tst = str_replace("\r\n", "\n", $tst);
			$txtary = explode("\n", $tst);
			foreach ($txtary as $t) {
				$txt .= "   " . $t . chr(10);
			}
			if ($ary[0] == 'fl_resale_fees_type') {
				$data['fl_resale_fees_type'] = '';
				$data['fl_resale_fees_msg'] = "(See Cover Sheet)";
			} else {
				$data[$ary[0]] = "(See Cover Sheet)";
			}
		}
	}
	
	$data['fl_ord_asmt_pmt'] = number_format($data['ord_asmt_pmt'], 2);
	$int = $data['ord_asmt_int'];
	if ($int == "M") $int = "Month";
	elseif ($int == "A") $int = "Year";
	elseif ($int == "Q") $int = "Quarter";
	elseif ($int == "S") $int = "6 Months";
	else $int = "(Other)";
	$data['fl_ord_asmt_int'] = $int;
	
	if ($data['ord_print'] == "Y") $days = 35;
	else $days = 30;
	$fl_last_update = date('M j, Y', strtotime(date('Y-m-d', time()) . " + " . $days . " Days"));
	
	$comments = "IMPORTANT INFORMATION:" . chr(10) . chr(10)
		. "This Estoppel was generated " . $data['ReportDateTime'] . ' and the information contained '
		. "herein was accurate to the best of the preparer's knowledge at that time." . chr(10) . chr(10)
		. "The account balances may change at any time after this Estoppel was prepared as payments are "
		. "received and new charges applied. Future assessment amounts are subject to change when new "
		. "budgets are prepared and implemented." . chr(10) . chr(10);
	if ($data['ord_update_for'] > '') {
		$comments .= "This Estoppel is an update of order number " . $data['ord_number'] 
			. ". Additional updates ";
	} else {
		$comments .= "Updates to this Estoppel ";
	}
	$comments .= "may be ordered at no charge until " . $fl_last_update . " by visiting the ResaleDocPro "
		. "website at www.resaledocpro.com. The original order number, above, is "
		. "required to order an update." . chr(10);
	$data['comments'] = $comments;
	
	if ($data['ord_transfer'] == 'Y' && $data['ca_closing_spcl_asmt'] != "Y"
	  && $data['ord_spcl_bal'] > 0) {
		$data['comments'] .= chr(10) . "NOTE: This association requires that any remaining balance "
			. "on a Special Assessment be paid when the home/unit is transferred to a new owner.";
	}
		
	if ($txt > '') {
		$data['comments'] .= chr(10) . chr(10) . 'ANSWERS THAT WERE TOO LARGE TO FIT ON THE FORM:' 
			. chr(10) . chr(10) . $txt;
	}	
	
	$txt = '';
	if (strlen($data['ord_proration_text']) > 0) {
		$t = $data['ord_proration_text'];
		$txt = chr(10) . chr(10) . 'PRORATION INFORMATION:' . chr(10)
			. '  ' . SplitLine($t, 100, "pdf", true, false);
		$data['comments'] .= $txt;
	}

	$txt = '';
	if (strlen($data['ord_closing_msg']) > 0) {
		$t = $data['ord_closing_msg'];
		$txt = chr(10) . chr(10) . 'CLOSING INFORMATION:' . chr(10)
			. '  ' . SplitLine($t, 100, "pdf", true, false);
		$data['comments'] .= $txt;
	}

	$txt = '';
	if (strlen($data['ca_notes']) > 0) {
		$t = $data['ca_notes'];
		$txt = chr(10) . chr(10) . 'ASSOCIATION NOTES:' . chr(10)
			. '  ' . SplitLine($t, 100, "pdf", true, false);
		$data['comments'] .= $txt;
	}

	if (stripos($outPath, "draft") !== false) {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customdrafts\\";
	} else {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customforms\\";
	}
	$formPath .= $data['ord_report_form'] . ".pdf";
	
	if (!is_file($formPath)) {
		clearstatcache(true);
		trigger_error("Missing Custom Lender Form: " . $formPath);
		unset($data);		
		return "Custom Lender Form not found.";
	}
	clearstatcache(true);

$txt = "In:  " . $formPath;
$txt .= "<br>Out: " . $outPath . "<br>";
$txt .= print_r($data, true);
//die($txt);

	require_once('SetaPDF/Autoload.php');
	
	$writer = new SetaPDF_Core_Writer_File($outPath);
	$document = SetaPDF_Core_Document::loadByFilename($formPath, $writer);
	
	$formFiller = new SetaPDF_FormFiller($document);
	$fields = $formFiller->getFields();
	
	foreach ($data AS $name => $value) {
		if (isset($fields[$name])) {
			$field = $fields[$name];
			try {
			    $field->setValue($value, "WinAnsi");
			} catch (Exception $e) {
				// debug invalid field values for checboxes
				#var_dump($name);
				#var_dump($value);
				#var_dump($field->getButtons());
				#throw $e;
			}
		}
	}
	$fields->flatten();
	$document->save()->finish();
	unset($data);
	return "success";
}

function CreateTREC($ord, $uid) 
{
	// return "success" or error message.
	
	if ($ord < 1) 		return "Invalid order ID.";
	if ($uid == -1)		return "Invalid user ID.";
	
	$outPath = $_SESSION['sn_report_path'];
	if (!$outPath > '')	return "Invalid output path.";
	
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
	
	$txt = $_SERVER['DOCUMENT_ROOT'];
	if (stripos($txt, "test") !== false) {
		$postUrl = 'https://www.thenewais.com/software/Setasign-save.php';
	} elseif (stripos($txt, "adinew") !== false) {
		$postUrl = 'http://208.6.48.16/software/Setasign-save.php';
	} else {
		$postUrl = 'https://www.resaledocpro.com/software/Setasign-save.php'; 
	}
	
	// Run the data query.
	global $data;
	$data = GetCustomData($ord, $uid);
	if (count($data) == 0) return "No custom report data found.";
	$data = ReadPrep($data);
	extract($data);
	
	if (stripos($ord_report_form, "32") !== false) $condo = true;
	else $condo = false;
	
	// add any needed heading to comments.
	if ($data['comments'] > '') {
		$data['comments'] = "ASSOCIATION NOTES:" . chr(10) . chr(10) . $data['comments'];
	}
	
	// CCR Vio.
	$home_ccr_text = str_replace("Violations found: ", "", $home_ccr_text);
	$data['home_ccr_text'] = $home_ccr_text;
	
	// Add fields code_violations, code_violations_msg
	$txt = '';
	if ($ca_lit_violations == "N" && $home_code_vio == "N") {
		$txt = "(None)";
		$data['code_violations'] = "No";
	
	} else {
		// build individual texts
		if ($ca_lit_violations == "Y" || $home_code_vio == "Y") {
			$data['code_violations'] = "Yes";
		} else {
			$data['code_violations'] = "";
		}
		$txt = "Association: ";
		if ($ca_lit_violations == "N") $txt .= "(None)";
		elseif ($ca_lit_violations == "S") $txt .= "(See included document.)";
		else $txt .= $ca_lit_violations_text;
		
		$txt .= "  Home: ";
		if ($home_code_vio == "U") $txt .= "(No representation.)";
		elseif ($home_code_vio == "Y") $txt .= $home_code_text;
		else $txt .= "(None)";
	}
	$data['code_violations_msg'] = $txt;
	$code_violations_msg = $txt;
	
	// build transfer_fees_list
	if (!$ord_capital_desc > '') $ord_capital_desc = "Capital Contribution";
	if (!$ord_deposit_desc > '') $ord_deposit_desc = "Deposits";
	if (!$ord_fixed_desc > '') $ord_fixed_desc = "One-Time Payments";
	
	$a = array();
	$a[] = array("Administrative Transfer Fee", $ord_admin_xfer_payee, 'ord_admin_xfer_amt');
	$a[] = array("Advance Regular Assessments", "Association", 'ord_asmt_total');
	$a[] = array("Advance Special Assessments", "Association", 'ord_spcl_total');
	$a[] = array("Advance Master Assn. Asmts.", $ca_master_name, 'ord_mstr_total');
	$a[] = array("Advance Parking Fees", "Association", 'ord_park_total');
	$a[] = array($ord_addl_desc, "Association", 'ord_addl_total');
	$a[] = array($ord_other_desc, "Association", 'ord_other_total');
	if (!$condo) {
		$a[] = array($ord_capital_desc, "Association", 'ord_capital_amt');
	}
	$a[] = array($ord_deposit_desc, "Association", 'ord_deposit_amt');
	$a[] = array($ord_fixed_desc, "Association", 'ord_fixed_amt');
	
	$txt = '';
	$tot = 0;
	
	foreach ($a as $i => $ary) {
		$amt = $data[$ary[2]];
		$tot = $tot + $amt;
		$amt = number_format($amt, 2);
		$data[$ary[2]] = $amt;
		if ($data[$ary[2]] > 0) {
			$feetype = substr($ary[0], 0, 35);
			$payto = substr($ary[1], 0, 35);
			$txt .= chr(10) . str_pad($feetype, 36) . str_pad($payto, 36)
				. str_pad($amt, 10, " ", STR_PAD_LEFT);
		}
	}
	
	if ($tot == 0) $txt = "(None)";
	$data['transfer_fees_list'] = $txt;
	$transfer_fees_list = $txt;
	
	// test for fields being too long. if so, add to comments.
	$ary = array();
	
	/* 
		Question C & D are different on Condo and PUD.
		On Condo, C asks for both reg & spcl assessments and D asks
			for OTHER amounts currently due to association and what
			they are for.
		On PUD, C asks only for Spcl Asmt and D asks for ALL amounts due.
			D does not ask what it is for.
	*/
	if ($condo) {
		if ($data['ca_rules_sale_restrictions'] == 'Yes') {
			$data['TREC_Ab'] = "(ukn)";
		} else {
			$data['TREC_Ab'] = "(n/a)";
		}
		
		if ($ord_asmt_bal == "(None)") $asmtbal = 0;
		else $asmtbal = NumberFromText($ord_asmt_bal);
		if ($ord_spcl_bal == "(None)") $spclbal = 0;
		else $spclbal = NumberFromText($ord_spcl_bal);
		
		$asmts = $asmtbal + $spclbal;
		if ($asmts > 0) $data['TREC_Ca'] = "Yes";
		else $data['TREC_Ca'] = 'No';
		if ($asmts == 0) $asmts = "(None)";
		else $asmts = number_format($asmts, 2);
		$data['TREC_Cb'] = $asmts;
		$txt = '';
		if ($asmtbal != 0) $txt = "Regular Asmt";
		if ($spclbal != 0) {
			if ($txt > '') $txt .= " & ";
			$txt .= "Special Asmt";
		}
		if ($asmts < 0) $txt .= "  ($" . $asmtbal 
			. " credit balance will be applied to new owner.)";
		elseif ($txt == '') $txt = "(n/a)";
		$TREC_Cc = $txt; 
		$data['TREC_Cc'] = $txt;
		
		$totlbal = NumberFromText($ord_due_from_seller, "Y");
		$other = $totlbal - ($asmtbal + $spclbal);
		if ($other > 0) $data['TREC_Da'] = "Yes";
		else $data['TREC_Da'] = "No";
		if ($other == 0) $other = "(None)";
		else $other = number_format($other, 2);
		$data['TREC_Db'] = $other;
		$txt = '';
		if ($ord_mstr_bal != 0) $txt = "Master Assn, ";
		if ($ord_addl_bal != 0) $txt .= $ord_addl_desc . ", ";
		if ($ord_park_bal != 0) $txt .= "Parking Fees, ";
		if ($ord_other_bal != 0) $txt .= $ord_other_desc . ", ";
		if ($ord_fines_bal != 0) $txt .= "Fines, ";
		if ($ord_late_fees_bal != 0) $txt .= "Late Fees, ";
		if ($ord_interest_bal != 0) $txt .= "Interest, ";
		if ($ord_demand_fees_bal != 0) $txt .= "Demand Fees, ";
		if ($ord_atty_fees_bal != 0) $txt .= "Attorney Fees, ";
		if ($ord_exit1_amt != 0) $txt .= $ord_exit_desc . ", ";
		if ($ord_exit2_amt != 0) $txt .= $ord_exit2_desc . ", ";
		if ($ord_exit3_amt != 0) $txt .= $ord_exit3_desc . ", ";
		if ($ord_exit4_amt != 0) $txt .= $ord_exit4_desc;
		$txt = trim($txt, ", ");
		if ($txt == '') {
			$txt = "(n/a)";
		} elseif (is_numeric($other) && $other < 0) {
			$txt .= "  (Will be applied to new owner.)";
		}
		$TREC_Dc = $txt;
		$data['TREC_Dc'] = $txt;
					
		$txt = '';
		$ins = $ca_ins_reporting;
		$cov = $ca_ins_prop_common_units;
		if ($ins == "C") $txt = "(Contact agency.)";
		elseif ($ins == "A") $txt = "(See certificate.)";
		elseif ($cov == "A") $txt = "(No property coverage.)";
		elseif ($cov == "Y") $data['TREC_Ja'] = "Yes";
		else $data['TREC_Ja'] = "No";
		$data['TREC_Jb'] = $txt;
		
		$land = $data['ca_land_ownership'];
		$txt = '';
		if ($land == "F" || $land == "A") {
			$data['TREC_M'] = "(No leased land.)";
		} else {
			$data['TREC_M'] = "(See lease for this information.)";
		}
		
//		if ($transfer_fees_list == "(None)") $data['TREC_O'] = "(None)";
//		else $data['TREC_O'] = "(See cover sheet.)";
		
		if ($data['ord_capital_amt'] > 0) {
			$data['TREC_P'] = number_format($data['ord_capital_amt'],2);
		} else {
			$data['TREC_P'] = "(None)";
		}
			
		$ary[] = array('TREC_Cc', 'C: Unpaid Assessments', 30);
		$ary[] = array('TREC_Dc', 'D: Other Unpaid Charges', 60);
		$ary[] = array('ca_lit_suits_filed_text', 'I: Pending Litigation', 80);
		$ary[] = array('home_ccr_text', 'K: Home CC&R Violations', 80);
		$ary[] = array('code_violations_msg', 'L: Health or Building Code Violations', 80);
	
	} else {
		// This is the PUD form
		$ary[] = array('ca_fin_special_reason', 'C: Reason for Special Assessment', 50);
		$ary[] = array('ca_lit_any_text', 'H: Pending Litigation', 60);
		$ary[] = array('home_ccr_text', 'I: Home CC&R Violations', 80);
		$ary[] = array('code_violations_msg', 'J: Health or Building Code Violations', 20);
		
		if ($ord_due_from_seller < 0 && $ord_transfer == 'Y') {
			$data['neg_bal_msg'] = "(Will be applied to new owner.)";
		}
	}
	
	$txt = '';
	foreach($ary as $i => $d) {
		if (strlen(${$d[0]}) > $d[2] || strpos(${$d[0]}, "\n") !== false) {
			$txt .= chr(10) . $d[1] . chr(10);
			
			$t = explode("\n", ${$d[0]});
			foreach ($t as $line) {
				$txt .= "    " . $line . chr(10);
			}
			$data[$d[0]] = "(See cover sheet.)";
		}
	}
	
	if ($condo) {
		foreach($a as $i => $d) {		
			$tst = $data[$d[2]];
			$tst = NumberFromText($tst,"N");
			if (!is_numeric($tst)) {
				echo 'Invalid value in ' . $data[$d[2]];
				unset($a[$i]);
			} elseif ($tst == 0) {
				unset($a[$i]);
			}
		}
		if (count($a) == 0) {
			$data['TREC_O1a'] = "(None)";
			
		} elseif (count($a) > 3) {
			$txt .= chr(10) . "O: Transfer Fees" . chr(10);
			$t = explode(chr(10), $data['transfer_fees_list']);
			foreach ($t as $line) {
				$txt .= "    " . $line . chr(10);
			}
			$data['TREC_O1a'] = "(See cover sheet.)";
			
		} else {
			// load into individual fields
			$x = 1;
			foreach($a as $i => $ary) {
				$fld = "TREC_O" . $x;
				$data[$fld . "a"] = $ary[0];
				$data[$fld . "b"] = $ary[1];
				$data[$fld . "c"] = number_format(${$ary[2]}, 2);
				$x++;
			}
		}
		
	} else {
		if (substr_count($data['transfer_fees_list'], chr(10)) > 3) {
			$txt .= chr(10) . "K: Transfer Fees" . chr(10);
			$t = explode(chr(10), $data['transfer_fees_list']);
			foreach ($t as $line) {
				$txt .= "    " . $line . chr(10);
			}
			$data['transfer_fees_list'] = "(See cover sheet.)";
		}
	}
	
	$data['comments'] .= chr(10) 
		. "BUYER(S) SHOULD COMPLETE THE NEW OWNER INFORMATION FORM";
	if (stripos($data['ord_closing_msg'], "gate directory") !== false) {
		$data['comments'] .= " AND THE GATE DIRECTORY FORM";
	}
	$data['comments'] .=  " AND TAKE TO CLOSING." . chr(10) . chr(10)
		. $data['ord_closing_msg'] . chr(10);
		
// If home is in collection or has been liened, print note with attorney info:
	if ($home_collection == 'Y' || $home_lien == 'Y'
	 || $home_foreclosure == "Y" || $ord_owner_balances == 'C') {
		$data['ord_due_from_seller'] = "(See cover page.)";
		
		$data['comments'] .= chr(10) . chr(10) . 'This home is in collection. '
			. 'Contact attorney for payoff';
		if (strlen($atty_company) > 0 || strlen($atty_phone) > 0) {
			$txt = ":" . chr(10);
			if (strlen($atty_company) > 0) 	$txt .= "  " . $atty_company . chr(10);
			if (strlen($atty_addr) > 0) {
				$txt .= "  " . $atty_addr . chr(10);
				$txt .= "  " . $atty_csz . chr(10);
			}
			if (strlen($atty_phone) > 0) 	$txt .= "  Phone: " . $atty_phone . chr(10);
			if (strlen($atty_fax) > 0) 		$txt .= "  Fax:   " . $atty_fax . chr(10);
			if (strlen($atty_email) > 0) 	$txt .= "  Email: " . $atty_email . chr(10);
			$data['comments'] .= $txt;
			$txt = '';
		} else {
			$data['comments'] .= ".";
		}
	 } else {
		 // not in collection
		$data['comments'] .= chr(10) . "NOTE: Owner balances shown are as of the date " 
			. "this report was created and are subject to immediate change.";
	} // end of home in collection
		
// Load message for credit balances.
	if ($ord_due_from_seller < 0 && $ord_transfer == 'Y') {
		$data['neg_bal_msg'] = "(Will be applied to new owner.)";
		$data['comments'] .= chr(10) . chr(10) . "The current owner has an overall credit "
			. "balance of $" . $ord_due_from_seller . ". "
			. "That credit will be applied to the new owner. No refunds will be issued "
			. "by the association.";
	}
	
	if ($data['ca_ins_reporting'] == "A") {
		$ins = '';
		if ($ca_ins_agency_name > '') $ins .= "  " . $ca_ins_agency_name . chr(10); 
		if ($ca_ins_agency_addr > '') $ins .= "  " . $ca_ins_agency_addr . chr(10); 
		if ($ca_ins_agency_csz > '') $ins .= "  " . $ca_ins_agency_csz . chr(10); 
		if ($ca_ins_agency_contact > '') $ins .= "  Contact: " . $ca_ins_agency_contact . chr(10); 
		if ($ca_ins_agency_phone > '') $ins .= "  Phone: " . $ca_ins_agency_phone . chr(10); 
		if ($ca_ins_agency_fax > '') $ins .= "  Fax: " . $ca_ins_agency_fax . chr(10); 
		if ($ca_ins_agency_email > '') $ins .= "  Email: " . $ca_ins_agency_email . chr(10); 
		if ($ins > '') {
			$data['comments'] .= chr(10) . chr(10) . "Insurance Agency:" . chr(10) . $ins;
		}
	}
	
	if ($txt > '') {
		if ($data['comments'] > '') $data['comments'] .= chr(10) . chr(10);
		$txt = 'ANSWERS THAT WERE TOO LONG TO FIT ON THE FORM:' . chr(10) . $txt;
		$data['comments'] .= $txt;
	}	 

	if (stripos($outPath, "draft") !== false) {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customdrafts\\";
	} else {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\customforms\\";
	}
	$formPath .= $data['ord_report_form'] . ".pdf";
	
	if (!is_file($formPath)) {
		clearstatcache(true);
		trigger_error("Missing Custom Lender Form: " . $formPath);
		unset($data);
		return "Custom Lender Form not found.";
	}
	clearstatcache(true);

$txt = "In:  " . $formPath;
$txt .= "<br>Out: " . $outPath . "<br>";
$txt .= print_r($data, true);
//die($txt);

	require_once('SetaPDF/Autoload.php');
	
	$writer = new SetaPDF_Core_Writer_File($outPath);
	$document = SetaPDF_Core_Document::loadByFilename($formPath, $writer);
	
	$formFiller = new SetaPDF_FormFiller($document);
	$fields = $formFiller->getFields();
	
	foreach ($data AS $name => $value) {
		if (isset($fields[$name])) {
			$field = $fields[$name];
			try {
			    $field->setValue($value, "WinAnsi");
			} catch (Exception $e) {
				// debug invalid field values for checboxes
				#var_dump($name);
				#var_dump($value);
				#var_dump($field->getButtons());
				#throw $e;
			}
		}
	}
	$fields->flatten();
	$document->save()->finish();
	unset($data);
	return "success";
}

function CreateLenderForm($ord=-1, $uid=-1, $lend=-1, $outPath='')
{
	// returns "success" or error message.
	global $comments;
	
	if ($ord < 1) 		return "Invalid order ID.";
	if ($uid == -1)		return "Invalid user ID.";
	if ($lend < 1)		return "Invalid lender ID.";
	if (!$outPath > '')	return "Invalid output path.";
	
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
		
	// Fetch the regular lender fields and answers.
	global $data;
	$data = GetLenderData($ord, $uid);
	if (count($data) == 0) { 
		unset($data);
		return "No lender report data found.";
	}
	$data = ReadPrep($data);
	
	// master fees over $50
	$txt = '';
	$amt = '';
	$int = '';
	if ($data['ca_has_master_YN'] == "No") $txt = "(n/a)";
	elseif ($data['ca_master_balances'] == "No") $txt = "(Contact Master)";
	else {
		$amt = $data['mstr_pmt_amt_text_short'];
		$int = $data['ord_mstr_int'];
		if (!is_numeric($amt)) {
			$txt = "(Contact Master)";
		} elseif ($int == 'O') {
			$txt = "(Contact Management)";
		} else {
			if ($int == 'A') 		$amt = round(($amt / 12), 2);
			elseif ($int == 'S')	$amt = round(($amt / 6), 2);
			elseif ($int == 'Q')	$amt = round(($amt / 4), 2);
			if ($amt > 50) $txt = "Yes";
			else ($txt = "No");
		}
	}
	if ($txt != 'Yes' && $txt != 'No') $data['ca_master_fees_over_50_msg'] = $txt;
	else $data['ca_master_fees_over_50'] = $txt;
		
	// unconveyed units
	$num = $data['ca_units_completed'] - $data['ca_units_conveyed'];
	if ($num < 0) $num = 0;
	$data['ca_units_not_conveyed'] = $num;
	
	// reserves study in last 3 years
	$data['ca_fin_last_reserves_study_3'] = '(not set)';
	$data['ca_fin_last_reserves_study_ukn'] = '(not set)';
	$val = $data['ca_fin_reserves_study'];
	$yr1 = $data['ca_fin_last_reserves_study'];

	if ($val == '(Unknown)') {
		$data['ca_fin_last_reserves_study_3'] = 'Unknown';
		$data['ca_fin_last_reserves_study_ukn'] = 'Unknown';
	} elseif ($val == 'No') {
		$data['ca_fin_last_reserves_study_3'] = 'No';
		$data['ca_fin_last_reserves_study_ukn'] = '';
	} elseif ($val == 'Yes') {
		if (!is_numeric($yr1)) {
			$data['ca_fin_last_reserves_study_3'] = 'Unknown';
			$data['ca_fin_last_reserves_study_ukn'] = 'Unknown';
		} else {
			$yr2 = date('Y', time());
			if (($yr2 - $yr1) > 3) {
				$data['ca_fin_last_reserves_study_3'] = 'No';
			} else {
				$data['ca_fin_last_reserves_study_3'] = 'Yes';
			}
			$data['ca_fin_last_reserves_study_ukn'] = '';
		}
	}
		
	// budget ending month
	$val = $data['ca_fin_budget_beg_month'];
	if (strlen($val) == 0 || strpos($val, "?") !== false) {
		$data['ca_fin_budget_end_month'] = "";
	} else {	
		$a = array("Jan" => "Dec", "Feb" => "Jan", "Mar" => "Feb", "Apr" => "Mar",
			"May" => "Apr", "Jun" => "May", "Jul" => "Jun", "Aug" => "Jul",
			"Sep" => "Aug", "Oct" => "Sep", "Nov" => "Oct", "Dec" => "Nov");
		$data['ca_fin_budget_end_month'] = $a[$val];
		unset($a);
	}
	
	// Add the phasing fields, with blank values, so that they will be available
	//	even when no phasing info is included with the lender answers.  These
	//	values will be overwritten should they be present in lender answers.
	$a = array(
		"subject_phase_facilities_completeYN",
		"subject_phase_facilities_complete",
		"subject_phase_planned",
		"subject_phase_completed",
		"subject_phase_incomplete",
		"subject_phase_declarant",
		"subject_phase_conveyed",
		"subject_phase_owner",
		"subject_phase_primary",
		"subject_phase_secondary",
		"subject_phase_investor",
		"subject_phase_assn_owned",
		"subject_phase_declarant_rented",
		"subject_phase_bldgs",
		"subject_phase_offsite",
		"subject_phase_for_sale",
		"subject_phase_for_sale_project",
		"subject_phase_sales_90",
		"subject_phase_sales_90_project",
		"subject_phase_contract",
		"subject_phase_contract_project"	
	);
	foreach($a as $v) {
		$data[$v] = '';
	}
	unset($a);
	
	// Add special fields for ALL reports.
	// Again, these will be overridden if present in special questions.
	
	$data['comments'] = '';
	
	$txt = '';
	if ($data['ca_const_type'] == "N" || !$data['ca_control_turned_over'] > ''
	|| $data['ca_control_turned_over'] == "(Unknown)") {
		// leave blank;
	} elseif ($data['ca_control_turned_over'] == "No") {
		$txt = "No";
	} else {
		// month is text ('Jan', 'Feb', ... '???', 'Ukn')
		// year is number or '????'. Can be in future.
		// the year, at least, is required.
		$month = intval($data['ca_control_turnover_month']);
		$year = $data['ca_control_turnover_year'];
		if ($year > 1900) {
			if (!$month > '' || $month == "???" || $month == "Ukn") $month = date('m', time());
			else $month = date('m', strtotime("2016-" . $month . "-01"));
			$turn = strtotime($year . "-" . $month . "-01");
			$dif = time() - $turn;
			if ($dif < 0) {
				$txt = "No";
			} else {
				$dif = $dif / 365 / 24 / 60 / 60;
				if ($dif < 3) $txt = "Yes";
				else $txt = "No";
			}
		}
	}
	$data['ca_const_converted_turnover_3'] = $txt;
	
	// conversion fields
	$txt = '';
	$year2 = '';
	$year = $data['ca_const_year_converted'];
	if ($data['ca_const_type'] == "N") {
		$txt = '(n/a)';
	} elseif (strlen($year) == 0) {	
		$txt = "(ukn)";
	} elseif (!is_numeric($year)) {
		$txt = "(ukn)";
	} else {
		$year = intval($year);
		$year2 = date('Y', time());
		$diff = $year2 - $year;
		if ($diff < 4) $txt = "Yes";
		else $txt = "No";
	}
	$data['ca_const_converted_3'] = $txt;
		
	if ($txt == "Yes" || $txt == "No") {
		$data['ca_const_converted_3_notblank'] = $data['ca_const_converted_3'];
	} else {
		$data['ca_const_converted_3_notblank'] = "No";
	}
	
	// Load needed Utilities checkboxes for all reports.
	$u = $data['ca_utilities_included'];
	
	// This is to keep "Irrigation Water" from triggering "Water".
	$u = str_ireplace("Irrigation Water", "Irrigation", $u);
	
	if ($u == "(None)")								$data['utilities_none'] = "Yes";
	if (stripos($u, "Air Conditioning") !== false)	$data['utilities_ac'] = "Yes";
	if (stripos($u, "Cable") !== false) 			$data['utilities_cable'] = "Yes";
	if (stripos($u, "Electric") !== false) 			$data['utilities_electric'] = "Yes";
	if (stripos($u, "Gas") !== false) 				$data['utilities_gas'] = "Yes";
	if (stripos($u, "Heat") !== false) 				$data['utilities_heat'] = "Yes";
	if (stripos($u, "Irrigation") !== false) 		$data['utilities_irrigation'] = "Yes";
	if (stripos($u, "Landscaping") !== false)		$data['utilities_landscaping'] = "Yes";
	if (stripos($u, "Mowing") !== false) 			$data['utilities_mowing'] = "Yes";
	if (stripos($u, "Pest") !== false) 				$data['utilities_pests'] = "Yes";
	if (stripos($u, "Snow") !== false) 				$data['utilities_snow'] = "Yes";
	if (stripos($u, "Telephone") !== false) 		$data['utilities_telephone'] = "Yes";
	if (stripos($u, "Trash") !== false) 			$data['utilities_trash'] = "Yes";
	if (stripos($u, "Water") !== false) 			$data['utilities_water'] = "Yes";
	if (stripos($u, "Sewer") !== false) 			$data['utilities_sewer'] = "Yes";
	$data['utilities_other'] = "No"; // There is no "Other" available to check.

//  This now comes from the lender query.
//	$data['ca_units_incomplete'] 	= $data['ca_units_planned'] - $data['ca_units_completed'];
	
	// Load the "comp_" fields.
	$data['comp_number_phases']		= $data['ca_const_phasing_num'];
	$data['comp_units_planned']		= $data['ca_units_planned'];
	$data['comp_units_completed']	= $data['ca_units_completed'];
	$data['comp_units_incomplete']	= $data['ca_units_incomplete'];
	$data['comp_units_unconveyed']	= $data['ca_units_completed'] - $data['ca_units_conveyed'];
	$data['comp_units_conveyed']	= $data['ca_units_conveyed'];
	$data['comp_units_rented']		= $data['ca_units_investor'];
	$data['comp_units_owner']		= $data['ca_units_owner'];
	$data['comp_units_primary']		= $data['ca_units_primary'];
	$data['comp_units_secondary']	= $data['ca_units_secondary'];
	$data['comp_units_for_sale'] 	= $data['ca_units_declarant'];
	$data['comp_units_dev_rented']	= $data['ca_units_declarant_rented'];
	
	if (isset($data['subject_phase_sales_90_project']))
		$data['comp_units_sales_90'] = $data['subject_phase_sales_90_project'];
	else $data['comp_units_sales_90'] = '(ukn)';
	if (isset($data['subject_phase_contract_project']))
		$data['comp_units_contract'] = $data['subject_phase_contract_project'];
	else $data['comp_units_contract'] = '(ukn)';
			
	// Create the "incp_" fields from the "comp_" fields. The values are copied.
	foreach($data as $key => $val) {
		if (substr($key, 0, 5) == "comp_") {
			$newkey = 'incp_' . substr($key, 5);
			$data[$newkey] = $data[$key];
		}
	}
	
	// If project is not complete, clear the "comp_" fields. If it is, clear "incp_".
	$comp = $data['ca_const_completed_all'];
	foreach($data as $key => $val) {
		$tst = substr($key, 0, 5);
		if ($tst == "comp_" && $comp != "Yes") $data[$key] = '';
		if ($tst == "incp_" && $comp == "Yes") $data[$key] = '';
	}
	if ($comp == 'Yes') {
		$txt = "(n/a)";
	} else {
		$unf = $data['ca_units_planned'] - $data['ca_units_completed'];
		if ($unf > 0) $txt = "There are " . $unf . " units still to be built. ";
		else $txt = "All units are completed. ";
		
		$fac = $data['ca_facilities_incomplete_note'];
		if ($fac == "(None)") 		$txt .= "All amenities/facilities are complete.";
		elseif ($fac == "(n/a)")	$txt .= "There are no amenities/facilities.";
		else $txt .= ' ' . $fac;
	}
	$data['ca_const_incomplete_note'] = $txt;
	
	// Add home_is_leasehold if not there.
	if (!array_key_exists('home_is_leasehold', $data)
	|| strlen($data['home_is_leasehold']) == 0) {
		$data['home_is_leasehold'] = "No";
	}
	
	// FNMA Message (Be sure multi-line is selected for field on form.)
	if (isset($data['ca_units_conveyed']) && is_numeric($data['ca_units_conveyed']) 
			&& $data['ca_units_conveyed'] > 20) {
		$data['FannieMae_20_pct_msg'] = 'Answer is based upon new 20% threshold for 21+ units '
			. 'implemented by Fannie Mae in July, 2018.';
	}
	
	$conn2 = ConnectDB();
			
	// For Quicken (12) only, retrieve seller exit fees.
	$exit_fees = 0;
	if ($lend == 12) {
		$sql = 'SELECT ca_closing_exit1_amt, ca_closing_exit2_amt,'
			.	'ca_closing_exit3_amt, ca_closing_exit4_amt '
			.	'FROM ca8 WHERE ca_id = ' . $data['ca_id'];
		$qry = mysqli_query($conn2, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving exit fees for Quicken:\n  "
				. mysqli_error($conn2) . '\n  SQL: ' . $sql);
			mysqli_close($conn2);
			unset($data);
			return "Could not retrieve exit fees for Quicken report.";
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			$exit_fees = $ca_closing_exit1_amt + $ca_closing_exit2_amt
				+ $ca_closing_exit3_amt + $ca_closing_exit4_amt;
		}
	}
	
	// Now add the field name and value from the special lender questions answers.
	// These will overwrite any key from above if it already exists.
	$sql = 'SELECT ansr_field, ansr_value FROM lender_answers '
		.	'WHERE ansr_ord = ' . $ord . ' AND ansr_lender = ' . $lend;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving special question answers:\n  "
			. mysqli_error($conn2) . '\n  SQL: ' . $sql);
		mysqli_close($conn2);
		unset($data);
		return "Could not retrieve answers to special questions.";
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$row = ReadPrep($row);
			$data[$row[0]] = $row[1];
		}
	}
	
	// Fetch the "blank if n/a" and "lender phasing" settings for the FORM.
	$blankna = false;
	$lender_phasing = false;
	$sql = 'SELECT lender_blank_na, lender_phasing FROM lender_forms '
		.	'WHERE lender_id = ' . $lend;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving blank n/a and phasing settings: "
			. mysqli_error($conn2) . '  SQL: ' . $sql);
		mysqli_close($conn2);
		unset($data);
		return "Could not retrieve blank n/a and phasing settings for form.";
	} else {
		$row = mysqli_fetch_row($qry);
		if($row[0] == 'Y') $blankna = true;
		if($row[1] == 'Y') $lender_phasing = true;
		mysqli_free_result($qry);
	}
	
	if ($lender_phasing && $data['ca_const_phasing_type'] == 'Y') {
		if (array_key_exists('subject_phase_planned', $data)
		 && array_key_exists('subject_phase_completed', $data)) {
			if (is_numeric($data['subject_phase_planned']) && is_numeric($data['subject_phase_completed'])) {
				$data['subject_phase_incomplete'] = 
					$data['subject_phase_planned'] - $data['subject_phase_completed'];
			} else {
				$data['subject_phase_incomplete'] = "(ukn)";
			}
			$fmts['subject_phase_incomplete'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 30, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '--',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> ''
			);
		} // end of needed fields there
	} // end of phased and form phasing.
	
	// Fetch any standard lender field formats for this lender form. The first
	//	element indicates that "(See Lender Report)" is used for overflow.
	$fmts = array();
	$sql = 'SELECT * FROM lender_formats '
		.	'WHERE fmt_lender = ' . $lend;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving lender field formats: "
			. mysqli_error($conn2) . '  SQL: ' . $sql);
		mysqli_close($conn2);
		unset($data);
		return "Could not retrieve lender field formats..";
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$fmts[$fmt_field] = array(
				'fmt_type'		=> 1,
				'fmt_width' 	=> $fmt_width, 
				'fmt_lines' 	=> $fmt_lines, 
				'fmt_blanked' 	=> $fmt_blanked,
				'fmt_blanked_field'	=> $fmt_blanked_field, 
				'fmt_forced'	=> $fmt_forced
			);
		}
		mysqli_free_result($qry);
	}
	// Now add the formats from the special questions. The first element sets
	//	the overflow message to '(See cover page.)'. 
	// The extra two elements are for the question title and question text used
	//	on the cover page, when needed. As the cover page is "plain text", any
	//	HTML in them must be stripped from those values.
	$sql = 'SELECT ques_field, ques_width, ques_lines, ques_blanked, '
		.	'ques_blanked_field, ques_forced, ques_title, ques_text '
		.	'FROM lender_questions '
		.	'WHERE ques_lender = ' . $lend;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving special lender questions and answers: "
			. mysqli_error($conn2) . '  SQL: ' . $sql);
		mysqli_close($conn2);
		unset($data);
		return "Could not retrieve the special questions formats.";
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			// Don't use ReadPrep() here.
			// Both title and text can contain HTML.
			extract($row);
			$fmts[$ques_field] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> $ques_width, 
				'fmt_lines' 	=> $ques_lines, 
				'fmt_blanked' 	=> $ques_blanked, 
				'fmt_blanked_field'	=> $ques_blanked_field,
				'fmt_forced'	=> ReadText($ques_forced),
				
				// either/both of these can contain HTML.
				'fmt_title'		=> HTMLtoPlainText($ques_title, "includeSetasign"),
				'fmt_text'		=> HTMLtoPlainText($ques_text, "includeSetasign")
			);
		}
		mysqli_free_result($qry);
	}
	
/*
	Array $data now contains all of the fields and answers except those created
	 by the special logic, below. 
	Array $fmts now contains all of the special formats except those added by special 
	 logic.	If a format is needed for a created field, it must be added to the array.
	
	All needed data has been retrieved, so close the connection.
*/
	mysqli_close($conn2);
	
// SPECIAL LOGIC FOR DIFFERENT FORMS
	
/*  
	Is it an established project?
	- At least 90% of the total units have been conveyed.
	- All units and facilities are 100% complete.
	- The project is not subject to phasing.
	- Control has been turned over to the owners.
	
	ca_const_completed_all includes units, facilites & phasing.
*/	
	$established = $data['ca_units_90_percent_conveyed'] == "Yes"
	 && $data['ca_const_completed_all'] == "Yes"
	 && $data['ca_control_turned_over'] == "Yes";

	// AAG Condo (131)
	if ($lend == 131) {
		if ($data['spcl_pmt_amt_text'] != '(n/a)') {
			$data['aagc_P4_prog'] = 'Yes';
		} else {
			$data['aagc_P4_prog'] = 'No';
			$data['ca_fin_special_reason'] = '';
		}
		if ($data['ca_has_master_YN'] == 'Yes' || $data['ca_addl_assn'] == 'Yes') {
			$data['aagc_P6_prog'] = 'Yes';
			$txt = '';
			if ($data['ca_addl_assn'] == 'Yes') 
				$txt = $data['ca_addl_assn_name'] . " (Contact management for info.)";
			if ($data['ca_has_master_YN'] == 'Yes') $txt .= "  (Master info on cover page.)";
			$data['aagc_P6a_prog'] = trim($txt);
			$fmts['aagc_P6a_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Contact Info',
				'fmt_text'		=> 'Second association/property management company:'
			);
		} else {
			$data['aagc_P6_prog'] = 'No';
		}
	}
	
	// AAG HECM PUD (126)
	if ($lend == 126) {
		if ($data['spcl_pmt_amt_text'] != '(n/a)') {
			$data['aag_P14_prog'] = 'Yes';
		} else {
			$data['aag_P14_prog'] = 'No';
			$data['ca_fin_special_reason'] = '';
		}
		if ($data['ca_has_master_YN'] == 'Yes' || $data['ca_addl_assn'] == 'Yes') {
			$data['aag_P15_prog'] = 'Yes';
			$txt = '';
			if ($data['ca_addl_assn'] == 'Yes') 
				$txt = $data['ca_addl_assn_name'] . " (Contact management for info.)";
			if ($data['ca_has_master_YN'] == 'Yes') $txt .= "  (Master info on cover page.)";
			$data['aag_P15a_prog'] = trim($txt);
			$fmts['aag_P15a_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Contact Info',
				'fmt_text'		=> 'Second association/property management company:'
			);
		} else {
			$data['aag_P15_prog'] = 'No';
		}
	}
	
	// American Pacific Condo (80)
	if ($lend == 80) {
		if ($established) {
			$data['ap_1a_prog'] = 
				$data['ca_units_owner_occupied_all'] - $data['ca_units_secondary'];
			$data['ap_1b_prog'] = $data['ca_units_secondary'];
			$data['ap_1c_prog'] = $data['ca_units_investor_res'];
			$data['ap_1d_prog'] = 
				$data['ap_1a_prog'] + $data['ap_1b_prog'] + $data['ap_1c_prog'];
			
			$data['ord_home_phase'] = '';
			$data['ap_2a2'] = '';
			$data['ca_units_conveyed'] = '';
			$data['ca_units_secondary'] = '';
			$data['ca_units_investor'] = '';
			$data['ap_2a10'] = '';
			$data['ap_2a11'] = '';
			$data['ap_2a12'] = '';
			$data['ca_units_planned'] = '';
			$data['ca_units_completed'] = '';
			$data['ap_2a13'] = '';
			$data['ap_2a14'] = '';
			$data['ca_facilities_list'] = '';
			$data['ap_2a15'] = '';
			$data['ap_2a16'] = '';
			$data['ap_2a17'] = '';
			$data['ap_2a18'] = '';
			$data['ap_2a19'] = '';
			
		} else {
			if ($data['ca_const_phasing_type'] == 'Y') {
				$txt = 'Only information for the subject phase is provided. '
					.	'Contact developer if more info is required.';	
				$data['ap_2a_rec_msg_prog'] =
					'Facilities shown are for entire project, not just subject phase.';
				$fmts['ap_2a_rec_msg_prog'] = array(
					'fmt_type'		=> 2,
					'fmt_width' 	=> 30, 
					'fmt_lines' 	=> 3, 
					'fmt_blanked' 	=> '',
					'fmt_blanked_field'	=> '', 
					'fmt_forced'	=> '',
					'fmt_title'		=> '',
					'fmt_text'		=> ''
				);
			
			} else {
				if ($data['ca_const_phasing_type'] == 'C') {
					$txt = 'Contact developer for all phasing information.';
				} else {
					$txt = 'This association is not subject to phasing. '
						. 'Values shown are for entire association.';
				}
				$data['ord_home_phase'] = '';
				$data['ap_2a2'] = '';
				$data['ap_2a10'] = '';
				$data['ap_2a11'] = '';
				$data['ap_2a12'] = '';
			}
			// following applies to all new construction
			$data['ap_2a_phasing_msg_prog'] = $txt;
			$fmts['ap_2a_phasing_msg_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 128, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> '',
				'fmt_text'		=> ''
			);
			$data['ap_2a_owner_occupied_prog'] = 
				$data['ca_units_owner_occupied_all'] - $data['ca_units_secondary'];
			
			if (!isset($data['ap_2a13']) || !is_numeric($data['ap_2a13'])) {
				$data['ap_2a13'] = "Unknown";
				$txt = "Unknown";
			} else {
				$val = $data['ca_units_planned'] - $data['ca_units_completed'];
				if ($data['ap_2a13'] > $val) {
					$data['ap_2a13'] = '(Error)';
					$txt = '(Error)';
				} else {
					$txt = $val - $data['ap_2a13'];
					if ($txt < 0) $txt = "(Error)";
				}
			}
			$data['ap_2a_unstarted_prog'] = $txt;
		}
	}
	// end of American Pacific (80)
	
	// American Security Mortgage (158)
	if ($lend == 158) {
		$E_load = array(
			'ams_E_a' 			=> $data['ca_const_completed_all'],
			// ams_E_b - no phasing & turned over
			// ams_E_c - SQ
			// ams_E_d - SQ
			'ams_E_e'			=> $data['ca_fin_special_now_or_planned'],
			'ams_E_year_built' 	=> $data['ca_const_year_built'],
			'ams_E_planned'		=> $data['ca_units_planned'],
			'ams_E_declarant'	=> $data['ca_units_declarant'],
			'ams_E_sold'		=> $data['ca_units_conveyed'],
			'ams_E_rented'		=> $data['ca_units_investor'],
			'ams_E_owner'		=> $data['ca_units_owner'],
			'ams_E_land'		=> $data['ca_land_ownership_fee_simple'],
			'ams_E_multi'		=> $data['ca_units_multiple_owned'],
			'ams_E_multi_text'	=> $data['ca_units_multiple_owned_text'],
			// ams_E_complete	ca_const_completed_all & ca_const_phasing_type
			'ams_E_control'		=> $data['ca_control_turned_over'],
			'ams_E_delinq'		=> $data['ca_fin_delinq_60_count']
		);
		
		$N_blank = array(
			'ca_const_substantial_rehab',
			'ca_const_conversion_non_gut',
			'ca_land_ownership_leasehold',
			'ca_const_bldgs_attachedYN',
			'ca_const_year_built',
			'ca_const_year_converted',
			'ord_home_phase',
			'ca_const_phasing_num',
			'ca_units_planned',
			'ca_units_declarant',
			'ca_units_conveyed',
			'subject_phase_contrac_project',
			'ca_units_investor',
			'ca_units_owner_occupied_all',
			'ca_land_ownership_fee_simple',
			'ca_units_multiple_owned',
			'ca_units_multiple_owned_text',
			'ca_fin_delinq_60_count',
		);
		
		if ($established) {
			// do this first
			foreach ($E_load as $fld => $val) {
				$data[$fld] = $val;
			}
			if ($data['ca_const_phasing_type'] == "N" && $data['ca_control_turned_over'] == 'Yes') {
				$data['ams_E_b'] = 'Yes';
			} else {
				$data['ams_E_b'] = 'No';
			}
			if ($data['ca_const_phasing_type'] == "N" && $data['ca_const_completed_all'] == 'Yes') {
				$data['ams_E_complete'] = 'Yes';
			} else {
				$data['ams_E_complete'] = 'No';
			}
			$fmts['ams_E_multi_text'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 60, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Single Entity Ownership',
				'fmt_text'		=> '2a - Number of units:'
			);
			
			// then this
			foreach ($N_blank as $fld) {
				$data[$fld] = '';
			}
			
		} else {
			// not established
			// nothing special required.
		}
	} // end of American Security Mortgage (158)
			
	
	// Banner Bank (119) & (121)
	if ($lend == 119 || $lend == 121) {
		// If insurance is not reported, blank almost all insurance fields.
		$except = array("ca_ins_reporting", "ca_ins_reporting_text", "ca_ins_flood_reqd",
			"ca_ins_agency_name", "ca_ins_agency_contact", "ca_ins_agency_addr",
			"ca_ins_agency_csz", "ca_ins_agency_phone", "ca_ins_agency_fax", "ca_ins_agency_email");
		if ($data['ca_ins_reporting'] != 'I') {
			foreach ($data as $fld => $val) {
				if (substr($fld, 0, 7) == "ca_ins_") {
					if (!in_array($fld, $except)) $data[$fld] = '';
				}
			}
		} // end of ins reporting not = 'I'
		
	} // end of Banner Bank (119) & (121)
	
	// BECU (63)
	// Sets message regarding special assessment.
	if ($lend == 63) {
		$val = $data['becuf_23_flag'];
		$txt = '';
		if ($val != 'NoSA') {
			if ($val == 'Xfer') {
				$txt =
				'There is a special assessment in effect for this unit, but no payment '
				. 'information is provided because the association requires that it be '
				. 'paid in full before the unit can be transferred.';
			} else {  // Interval
				$intr = $data['ord_spcl_int'];
				if ($intr == 'S') $txt = 'Semi-Annual Payments';
				elseif ($intr == '1') $txt = 'Due in Single Payment.';
				elseif ($intr == 'O') $txt = '(Different Payment Plan)';
			}
			$data['becuf_23_prog'] = $txt;
			$fmts['becuf_23_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 40, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question 23',
				'fmt_text'		=> 'Special Assessment Information:'
			);
		}
	}
	
	// Better Mortgage (101)
	if ($lend == 101) {
		// Q1c - Compute on-site mailing addresses.
		$data['bmc_1c_prog'] = $data['ca_units_conveyed_res'] - $data['ca_units_off_site_mail'];
				
		// Q5
		if ($data['ca_const_conversion'] == 'Yes') {
			$val = $data['ca_const_previous_use'];
			if (stripos($val, "motel") !== false || stripos($val, "hotel") !== false) { 
				$data['bmc_5b_prog'] = 'Yes';
			} else {
				$data['bmc_5b_prog'] = 'No';
			}
		}
		
		// Addendum page fields.
		if ($data['ca_units_90_percent_conveyed'] =='No'
		 || $data['ca_control_turned_over'] == 'No'
		 || $data['ca_const_phasing_type'] == 'Y'
		 || $data['ca_const_completed'] == 'No'
		 || $data['ca_facilities_complete_master'] == 'No') {
			// load the addendum fields
			$data['bmc_I1_prog'] = $data['ca_units_planned_res'];
			$data['bmc_I2_prog'] = $data['ca_units_owner_occupied'];
			$data['bmc_I3_prog'] = $data['ca_units_investor_res'];
			
			if ($data['ca_const_phasing_type'] == 'Y') {
				$data['bmc_IIa_prog'] = $data['ord_home_phase'];
				$data['bmc_II_msg_prog'] = 
					"(Only subject unit's phase is shown. Contact developer for other phases.)";
				$data['bmc_III_msg_prog'] = 
					"(Only subject unit's phase is shown. Contact developer for other phases.)";
			} else {
				$data['bmc_II_msg_prog'] = "(This project is not phased.)";
				$data['bmc_III_msg_prog'] = "(This project is not phased.)";
			}
			$data['bmc_IIIa_prog'] = $data['ord_home_phase'];
			$data['bmc_IIIb_prog'] = $data['ca_units_planned'];
			$data['bmc_IIIc_prog'] = $data['ca_units_completed'];
			if (!isset($data['bmc_IIId'])) $data['bmc_IIId'] = 0;
			$data['bmc_IIIe_prog'] = 
				$data['ca_units_planned'] - $data['ca_units_completed'] - $data['bmc_IIId'];
			if ($data['ca_const_completed'] == 'Yes') {
				$data['bmc_IIIf_prog'] = '(completed)';
			} else {
				$data['bmc_IIIf_prog'] = $data['ca_const_finished_future'];
			}
			
			$data['bmc_IV_2b_prog'] = $data['ca_facilities_complete'];
			$data['bmc_IV_7_8_prog'] = "(See documents.)";
			
			$fmts['bmc_II_msg_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> ''
			);
			$fmts['bmc_III_msg_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> ''
			);
		
			if (isset($data['bmc_IV_1a']) && $data['bmc_IV_1a'] == "Contact Master") {
				$data['bmc_IV_1_prog'] = "Unknown. Contact the Master Association for its fees.";
				$fmts['bmc_IV_1_prog'] = array(
					'fmt_type'		=> 2,
					'fmt_width' 	=> 2,	// intentional. forces it print on cover sheet. 
					'fmt_lines' 	=> 1, 
					'fmt_blanked' 	=> '', 
					'fmt_blanked_field'	=> '',
					'fmt_forced'	=> '',
					'fmt_title'		=> 'Question IV-1',
					'fmt_text'		=> 'Do the unit owners pay more than $50 per month toward the master HOA?'
				);
			}
			// end of addendum applies.
		} else {
			// blank regular fields on addendum
			$blanks = array('subject_phase_planned', 'subject_phase_conveyed', 'subject_phase_owner',
				'ca_has_master', 'ca_const_finished_future', 'ca_const_400_or_less', 'ca_units_stabilized');
			foreach ($blanks as $f) {
				$data[$f] = '';
			}	
		} 
	} // end of Better Mortgage (101)
	
	// Caliber Home Loans (48) or (93)
	if ($lend == 48) {
		$txt = "<b>The Caliber form requested has been discontinued.</b><br>"
			.	"Please use Change Order Options and select the 'Conventional "
			.	"Limited Attached Established 5 Or More' form.";
		die($txt);
	}
	if ($lend == 93) {
		// Top
		$txt = $data['ca_const_finished'];
		if (strlen($txt) == 0) $txt = "(unknown)";
		if (stripos($txt, "unknown") !== false) {
			$data['ca_const_finished'] = "(ukn)";
		} elseif (stripos($txt, 'comp') !== false) {
			$data['ca_const_finished'] = "(not)";
		} elseif (strlen($txt) > 3) {
			$data['ca_const_finished'] = substr($txt, -4);
		} else {
			$data['ca_const_finished'] = "(ukn)";
		}
		
		// Q2 & Q3
		if ($data['ca_units_10_percent_text'] == "(n/a)") {
			$data['ca_units_10_percent_text'] = '';
		}
		$units = $data['ca_units_planned'];
		
		if ($data['ca_units_conveyed'] == 0) {
			$data['ca_units_10_percent_text'] = "(No conveyed units.)";
			
		} elseif ($units == 0) {
			$data['ca_units_10_percent_text'] = "(Invalid Data - Contact Management)";
			
		} elseif (!is_numeric($data['ca_units_max_owned'])) {
			if ($units < 21) {
				$data['cal_2_ukn_prog'] = "(Uknown)";
			} else {
				$data['cal_2_pct_prog'] = "(Uknown)";
			}
				
		} else { 
			// good max_owned and good units_conveyed
			if ($data['ca_units_declarant_rented'] > $data['ca_units_max_owned']) {
				$max = $data['ca_units_declarant_rented'];
				$addtext = true;
			} else {
				$max = $data['ca_units_max_owned'];
				$addtext = false;
			}
			
			$pct = $max / $units;
			if ($units > 20) {
				if ($pct <= .1) {
					$data['ca_units_10_percent'] = 'No';
					$data['cal_2e_prog'] = "";
					$data['cal_2f_prog'] = "No";
					$data['cal_2g_prog'] = "No";
					$data['ca_units_10_percent_text'] = '';
				} elseif ($pct > .1 && $pct <= .2) {
					$data['ca_units_10_percent'] = 'Yes';
					$data['cal_2e_prog'] = "";
					$data['cal_2f_prog'] = "Yes";
					$data['cal_2g_prog'] = "No";
				} elseif ($pct > .2 && $pct <= .49) {
					$data['ca_units_10_percent'] = 'Yes';
					$data['cal_2e_prog'] = "";
					$data['cal_2f_prog'] = "No";
					$data['cal_2g_prog'] = "Yes";
				} else {
					$data['ca_units_10_percent'] = 'Yes';
					$data['cal_2e_prog'] = "";
					$data['cal_2f_prog'] = "";
					$data['cal_2g_prog'] = "";
					$data['cal_2_pct_prog'] = "(" . round($pct*100,2) . "%)";
				}
			} else {
				// < 20 units
				if ($max > 2) {
					$data['ca_units_10_percent'] = 'Yes';
					$data['cal_2e_prog'] = "Yes";
					$data['cal_2f_prog'] = "";
					$data['cal_2g_prog'] = "";
				} else {
					$data['ca_units_10_percent'] = 'No';
					$data['cal_2e_prog'] = "No";
					$data['cal_2f_prog'] = "";
					$data['cal_2g_prog'] = "";
					$data['ca_units_10_percent_text'] = '';
				}
			}
			if ($addtext) {
				$txt = $data['ca_units_10_percent_text'];
				if (strlen($txt) > 0) $txt .= chr(10);
				$txt .= "Developer owns and rents " . $max . " units.";
				$data['ca_units_10_percent_text'] = $txt;
			}

			if ($data['ca_units_10_percent'] == 'No') {
				$data['ca_units_10_percent_text'] = '';
			}
		} // end of good max_owned and units_conveyed > 0
	/*
	Question 5 as of 2019-03-22: Does the CA do any of the following:
		(a) HOA manages rental services [cal_5a]
		(b) Has mandatory rental pool
		(c) Has on-site registration, daily rentals, web site with booking tool [cal_5c3]
		(d) Restricted occupancy
		(e) Has a state/municipally issued license for hotel/motel or vacation rental. 
				[5e1] & [5e2]
		(f) [Dropped 8/25/21] Offers maid service, room service, central phone service.
	*/
		if (!isset($data['cal_5a']) ) $data['cal_5a'] = 'No';
//5c
		if (!isset($data['cal_5c2'])) $data['cal_5c2'] = 'No';
		if ($data['hotel_registration'] == "Yes" || $data['cal_5c2'] == "Yes") { 
			$data['cal_5c_prog'] = "Yes";
		} else {
			$data['cal_5c_prog'] = "No";
		}
// 5e
		if (!isset($data['cal_5e1'])) $data['cal_5e1'] = 'No';
		$tst = $data['ca_name'];
		if (stripos($tst, "vacation") !== false || stripos($tst, "rental") !== false) {
			$data['cal_5e2_prog'] = 'Yes';
		} else {
			$data['cal_5e2_prog'] = 'No';
		}
		
		if ($data['cal_5e1'] == "Yes" || $data['cal_5e2_prog'] == "Yes") {
			$data['cal_5e_prog'] = "Yes";
		} else {
			$data['cal_5e_prog'] = "No";
		}
		
/* 5f was dropped 8/25/21		
		if ($data['hotel_maid'] == "Yes"
		|| $data['hotel_room_service'] == "Yes"
		|| $data['hotel_phone'] == "Yes") {
			$data['cal_5f_prog'] = "Yes";
		} else {
			$data['cal_5f_prog'] = "No";
		}
*/		
		if ($data['cal_5a'] == "Yes" 
		|| $data['ca_rental_pool'] == "Yes"
		|| $data['cal_5c_prog'] == "Yes" 
		|| $data['ca_loan_restricted_occupancy'] == "Yes"
		|| $data['cal_5e_prog'] == "Yes") {
			$data['cal_5_prog'] = "Yes";
		} else {
			$data['cal_5_prog'] = "No";
		}
		
// Q9 & Q10
		if (!isset($data['cal_9a'])) $data['cal_9a'] = 'No';
		if (!isset($data['cal_9b'])) $data['cal_9b'] = 'No';
		if (!isset($data['cal_9c'])) $data['cal_9c'] = 'No';
		if ($data['cal_9a'] == "Yes" || $data['cal_9b'] == "Yes" || $data['cal_9c'] == "Yes") {
			$data['cal_9_prog'] = "Yes";
		} else {
			$data['cal_9_prog'] = "No";
			$data['cal_10a'] = '';
			$data['cal_10b'] = '';
			$data['cal_10c'] = '';
		}

// Q13
		if (!isset($data['cal_13']) || strlen($data['cal_13']) == 0) {
			$data['cal_13_prog'] = "(n/a)";
		}
		
// Q14 (old Q12)
		if ($data['ca_loan_ineligible6'] == 'No' 
		&& $data['ca_loan_ineligible7'] == 'No'
		&& $data['ca_loan_ineligible9'] == 'No') {
			$data['cal_14_prog'] = 'No';
		} else {
			$data['cal_14_prog'] = 'Yes';
		}

// Q16
		if ($data['ca_const_bldgs_qty'] == 0) $data['ca_const_bldgs_sq_ft_total'] = "(no buildings)";
// Q17
		if ($data['ca_const_bldgs_qty'] == 0) $data['ca_const_bldgs_sq_ft_commercial'] = "";
		
		if (!isset($data['cal_21b1'])) $data['cal_21b1'] = 'No';
		if (!isset($data['cal_21b2'])) $data['cal_21b2'] = 'No';
		if ($data['ca_loan_ineligible3'] == 'Yes'
		 || $data['cal_21b1'] == 'Yes'
		 || $data['cal_21b2'] == 'Yes') {
			$data['cal_21_prog'] = 'Yes';
		} else {
			$data['cal_21_prog'] = 'No';
		}

// Q21
		if (!isset($data['cal_21b1'])) $data['cal_21b1'] = "No";
		if (!isset($data['cal_21b2'])) $data['cal_21b2'] = "No";
		if ($data['ca_loan_ineligible3'] == "Yes"
		 || $data['cal_21b1'] == "Yes"
		 || $data['cal_21b1'] == "Yes") {
			$data['cal_21_prog'] = "Yes";
		} else {
			$data['cal_21_prog'] = "No";
		}
					
// Q25		
		if ($data['ca_land_use_inclusionary'] == 'Yes' 
		 || $data['ca_units_affordable'] > 0 
		 || $data['ca_units_stabilized'] > 0) {
			$data['cal_25_prog'] = "Yes";
		} else {
			$data['cal_25_prog'] = "No";
		}
		
// Q27 (Special Asmts)
		if ($data['ca_fin_special_now_or_planned'] == 'No') {
			// no SAs so blank fields
			$data['ca_fin_special_now_or_planned_text'] = '';
			$data['ca_fin_special_amt'] = '';
			$data['ca_fin_special_date_last'] = '';
			$data['cal_27b_3'] = '';
			$data['cal_27c'] = '';
			$data['ca_fin_special_unpaid'] = '';
			
		} elseif ($data['ca_fin_special_now'] == 'No') {
			// the SA is only planned
			$data['ca_fin_special_amt'] = '(ukn)';
			$data['ca_fin_special_date_last'] = '(ukn)';
			$data['cal_27b_3'] = '(ukn)';
			$data['cal_27c'] = '(n/a)';
			$data['ca_fin_special_unpaid'] = '(n/a)';

		} else {
			if (!isset($data['cal_27b_3'])) $data['cal_27b_3'] = '(ukn)';
			if (!isset($data['cal_27c'])) $data['cal_27c'] = '(ukn)';
		}
		
//Q28a		
		if ($data['ca_units_planned'] < 20) {
			$data['cal_28a_prog'] = '';
		} elseif ($data['cam_fidelity_coverage'] == 'None') {
			$data['cal_28a_prog'] = 'No';
		} else {
			$data['cal_28a_prog'] = 'Yes';
		}
		if ($data['ca_units_planned'] > 19 && $data['ca_ins_fidelity'] != 'Yes' 
				&& $data['ca_ins_fidelity'] != 'No') {
			$data['cal_28a_prog2'] = 
				"You must contact the insurance agency for the answer to this question.";
			$fmts['cal_28a_prog2'] = array(
				'fmt_title'		=> "Question 28a",
				'fmt_type'		=> 2,
				'fmt_width' 	=> 2, 	// Yes, that is correct. Forces to cover page.
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);	
		}
					
// New Construction or Newly Converted Only
		$showit = false;
		if (IsNewConstruction() && $data['ca_const_type'] == 'N') $showit = true;
		if (RecentlyConverted()) $showit = true;
		if (!$showit) {
		 	$data['cal_NC_1'] 		= '';
		 	$data['cal_NC_1a']		= '';
		 	$data['cal_NC_2']		= '';
		 	$data['cal_NC_3']		= '';
		 	$data['cal_NC_3_prog'] 	= '';
		 	$data['ca_loan_seller_excesses'] = '';
		 	$data['cal_NC_4_prog'] 	= '';
		 	$data['mstr_pmt_amt_text'] = '';
		
		} else {	
			if (isset($data['cal_NC_3']) && $data['cal_NC_3'] == 'N/A') { 
				$data['cal_NC_3_prog'] = "(No loans.)";
			} else {
				$data['cal_NC_3_prog'] = "(No loans.)";
			}
			if ($data['ca_loan_seller_excesses'] == '(Unknown)') {
				$data['cal_NC4_prog'] = '(Unknown)';
			}
		}
		
// Only question on page 3.
		if ($data['ca_ins_reporting'] == "C") {
			$data['cal_ins_prog'] = "See included certificate for all insurance information.";
		} elseif ($data['ca_ins_reporting'] == "A") {
			$data['cal_ins_prog'] = "Contact insurance agent for all insurance information.";
		} else {
			$data['cal_ins_prog'] = "See Lender Report for coverages.";
		}
		$fmts['cal_ins_prog'] = array(
			'fmt_type'		=> 2,
			'fmt_width' 	=> 80, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> "--",
			'fmt_blanked_field'	=> "", 
			'fmt_forced'	=> ""
		);	
		
	} // end of Caliber (93)
	
	// Caliber (164)
	if ($lend == 164) {
		// Q15a
		$txt = '';
		if ($data['ca_loan_ineligible1'] == 'Yes') {
			$data['cals_15a_prog'] = 'Yes';
			$txt = "Timeshare/Segmented ownership";
		}
		if ($data['ca_loan_restricted_occupancy'] == 'Yes') {
			$data['cals_15a_prog'] = 'Yes';
			if ($txt > '') $txt .= ', ';
			$txt .= "Restricted occupancy";
		}
		if ($txt > '') {
			$data['cals_15a_text_prog'] = $txt;
			$fmts['cals_15a_text_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 57, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> "",
				'fmt_title'		=> 'Question 15a',
				'fmt_text'		=> "Deed/resale restrictions that split ownership of property "
									. "or curtail an owner's ability to utilize the property."
			);	
		} else {
			$data['cals_15a_prog'] = 'No';
		}

		// Q26
		$tst = 'No';
		if ($data['ca_fin_separate_accts'] == 'Yes' && $data['ca_fin_bank_stmts'] == 'Yes')
			$tst = 'Yes';
		if ($data['cam_separate_accounts'] == 'Yes' && $data['ca_fin_reserves_transfers'] == 'Yes')
			$tst = 'Yes';
		if ($data['ca_fin_reserves_2_sigs'] == 'Yes') $tst = 'Yes';
		$data['cals_26_prog'] = $tst;
		
	} // end of Caliber (164)
	
	// Capital One Full Review (69)
	if ($lend == 69) {
	
		// Q6b - Previously hotel or motel
		if ($data['ca_const_type'] == "C") {
			$t = $data['ca_const_previous_use'];
			if (stripos($t, 'hotel') !== false || stripos($t, 'motel') !== false) {
				$data['cap_prog_6b'] = 'Yes';
			} else {
				$data['cap_prog_6b'] = 'No';
			}	
		}
		
		// Q15b - Load "other" utilities not included in assessments.
		$u = $data['ca_utilities_included'];
		if ($u == "(None)")	{
			$data['utilities_none'] = "Yes";
		} else {
			$data['utilities_none'] = "No";
		}
		
		$t = '';
		if (stripos($u, "Irrigation") !== false) 		$t .= "Irrigation Water, ";
		if (stripos($u, "Internet") !== false)			$t .= "Internet, ";
		if (stripos($u, "Pest") !== false) 				$t .= "Pest Control, ";
		if (stripos($u, "Telephone") !== false) 		$t .= "Telephone, ";
		if (stripos($u, "Trash") !== false) 			$t .= "Trash Service";
		$data['cap_prog_15j'] = trim($t, ", ");
		if ($t == "") $data['utilities_other'] = "";
		else $data['utilities_other'] = "Yes";
		
		// Q26 - Last reserves study.
		$res = $data['ca_fin_reserves_study'];
		if ($res == "No") {
			$data['cap_prog_26'] = "No";
			$data['ca_fin_reserves_date'] = '';
			
		} else {
			$d = $data['ca_fin_last_reserves_study'];
			if (strlen($d) < 4) $d = 0;
			elseif (is_numeric(substr($d, strlen($d)-4)))	$d = intval(substr($d, strlen($d)-4));
			elseif (is_numeric(substr($d, 0, 4))) 			$d = intval(substr($d, 0, 4));
			else $d = 0;
			if ($d < 1990) $d = 0;
			if ($d == 0) {
				// Yes/No will not be answered
				// date will be whatever is in database
			} else {
				$y = date("Y", time());
				if ($y - $d > 3) $data['cap_prog_26'] = "No";
				else $data['cap_prog_26'] = "Yes"; 
				$data['ca_fin_last_reserves_study'] = $d;
			}
		}
		
		// Q28 - Blank turnover date if (Not turned over.)
		if ($data['ca_control_turnover_date'] == "(Not turned over.)")
			$data['ca_control_turnover_date'] = '';
		
		// Fee for report.
		if ($data['ord_fee_total'] != "0.00") $data['cap_prog_charges'] = $data['ord_fee_total'];

	/*	NEW PROJECT ADDENDUM
		Fields on pages 3 & 4 should only be loaded if any of 5 (actually 4)
		form fields are answered "No".  Even then, certain sections should
		be blank if project has only a single phase or multiple phases.
		Those pages have 6 sections consisting of:
			Header
			Section 1 - Single phase only
			Section 2 - Multiple phases
			Sections 3 & 4 - BOTH single and multiple
			Footer
		If these pages are needed, fields in Header & Footer and Sections 3 & 4 
		are given the normal field name with a "_x" at the end.
		Fields in Section 1 have a "_1" end.
		Fields in Section 2 have a "_2" end.
		
		One array is created for each of the 3 types.  Those arrays are used to
		create the fields needed for that section from the regular lender query
		fields IF that section is needed.  Otherwise, no field is created and the
		output on the form will be blank.
	*/

		if ($data['ca_units_90_percent_conveyed'] == "Yes"
		&&  $data['ca_control_turned_over'] == "Yes"
		&&  $data['ca_const_completed_all'] == "Yes"
		&&  $data['ca_facilities_complete_master'] == "Yes") {
		
			// Don't create any new fields.
		
		} else {
		
			// If no subject phase shown on Approve Order, load the needed fields.
			if ($data['ca_const_phasing_type'] == 'N') {
				$data['subject_phase_planned'] = $data['ca_units_planned'];
				$data['subject_phase_completed'] = $data['ca_units_completed'];
				$data['subject_phase_conveyed'] = $data['ca_units_conveyed'];
				$data['subject_phase_owner'] = $data['ca_units_owner'];
				$data['subject_phase_investor'] = $data['ca_units_investor'];
			}
			
			// Load message for incomplete contstruction.
			if ($data['ca_facilities_complete_master'] == "Yes") {
				$data['ca_const_finished_future'] = "";
			} else {
				if ($data['ca_const_finished_future'] == "(Contact developer.)") {
					$data['ca_const_finished_future'] = "";
					$data['cap_prog_4_2a'] = "Contact developer for completion date.";
				} elseif (!$data['ca_const_finished_future'] > '' 
						|| $data['ca_const_finished_future'] == '(n/a)') {
					$data['ca_const_finished_future'] = "(unknown)";
				}
			}
			
			// Load field name arrays
			$all = array(		
				// header & footer
				"ca_name",
				"ca_URL",
				"ord_home_addr",
				"ord_home_csz",
				"cam_name",
				"signature_name",
				"signature_title",
				"signature_phone",
				"signature_email",
				"ReportDate",
				// Section 3 - Single AND Multiple phases
				"ord_home_phase", 
				"subject_phase_planned",
				"subject_phase_completed",
				"ca_const_phasing_num",
				"ca_units_planned",
				"ca_units_completed",
				// Section 4 - ALSO Single AND Multiple phases
				"mstr_payment_amt_blank",
				"ca_has_master_YN",
				// Default_to_Yes is set to "Yes" below.
				"ca_facilities_complete_master",
				"ca_const_finished_future",
				"ca_loan_seller_excesses",
				"ca_const_type",
				"ca_const_substantial_rehab",
				"ca_const_started",
				"ca_const_year_built"
			);
			$ary1 = array(		// Section 1 - Only 1 phase
				"ca_units_planned_res",
				"ca_units_owner_occupied",
				"ca_units_investor_res"
			);
			$ary2 = array(		// Section 2 - Multiple declared phases
				"ord_home_phase", 
				"subject_phase_planned",
				"subject_phase_conveyed",
				"subject_phase_owner",
				"subject_phase_investor",
				"ca_const_phasing_num",
				"ca_units_planned",
				"ca_units_conveyed",
				"ca_units_owner_occupied",
				"ca_units_investor",
			);
			// Load the "all" fields
			foreach($all as $f) {
				$fn = $f . "_x";
				if (isset($data[$f])) 	$data[$fn] = $data[$f];
				else $data[$fn] = '';
			}
			// no data field for this one. create it.
			$data['Default_to_Yes'] = "Yes";
			
			// add format entry for facilities incomplete note
			$fmts['ca_facilities_incomplete_note_x'] = array(
				'fmt_width' 	=> 72, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '(n/a)', 
				'fmt_blanked_field' => '',
				'fmt_forced'	=> ''
			);
			
			// Add other fields depending upon how many phases.
			if (is_numeric($data['ca_const_phasing_num']) && $data['ca_const_phasing_num'] > 1) {
				// multiple phases
				foreach ($ary2 as $f) {
					if (isset($data[$f])) 		$data[$f . "_2"] = $data[$f];
					else $data[$f . "_2"] = '';
				}
			} else {
				// unphased or single phase
				foreach ($ary1 as $f) {
					if (isset($data[$f])) 		$data[$f . "_1"] = $data[$f];
					else $data[$f . "_1"] = '';
				}
			}
			
			// if not conversion, blank related fields
			if ($data['ca_const_type'] != 'C') {
				$data["ca_const_substantial_rehab_x"] = '';
				$data["ca_const_started_x"] = '';				
				$data["ca_const_year_built_x"] = '';
			}
		} // end of last 2 pages needed
	} // end of Capital One (69)
	
	// Chase Combined Est/New (22), Attached Limited (37), and New Construction (76)
	// Chase (67) was deactivated July, 2018. Except for the following, it's logic has 
	//  been removed.
	if ($lend == 67) {
		die("<span style='color:red; font-weight:bold'>Chase (67) is no longer active. "
			. "<br>You must change this order to use a different Chase form.</span>");
	}
	
	// Chase Utilities - Chase (22), (37), and (92)
	if ($lend == 22 || $lend == 37 || $lend == 92) {
		
		// Chase puts all of these into "Other".
		if (stripos($u, "Irrigation") !== false) 		$data['utilities_other'] = "Yes";
		if (stripos($u, "Landscaping") !== false)		$data['utilities_other'] = "Yes";
		if (stripos($u, "Mowing") !== false) 			$data['utilities_other'] = "Yes";
		if (stripos($u, "Pest") !== false) 				$data['utilities_other'] = "Yes";
		if (stripos($u, "Snow") !== false) 				$data['utilities_other'] = "Yes";
		if (stripos($u, "Telephone") !== false) 		$data['utilities_other'] = "Yes";
		if (stripos($u, "Trash") !== false) 			$data['utilities_other'] = "Yes";
	} // end of both Chase (22) and (37)
	
	// Unit Counts - Chase (22), (76), and (92)	
	// Load the unit counts fields here, then blank what is not needed
	//	in each one's logic, below.
	if ($lend == 22 || $lend == 76 || $lend == 92) {
	
		if ($data['ca_has_master_YN'] == "Yes") {
			if ($data['mstr_pmt_amt_text_short'] == "(ukn)") {
				$data['ch_mstr_msg_prog'] = "(Contact Master for this info.)";
			} elseif (!is_numeric($data['mstr_pmt_amt_text_short'])) {
				$data['ch_mstr_msg_prog'] = "(Contact management.)";
			} else {
				$pmt = $data['mstr_pmt_amt_text_short'];
				$int = $data['ord_mstr_int'];
				if ($int == "M" || $int == "Q" || $int == "S" || $int == "A") {
					if ($int == "A") $pmt = $pmt/12;
					elseif ($int == "S") $pmt = $pmt/6;
					elseif ($int == "Q") $pmt = $pmt/3;
					if ($pmt > 50) {
						$data['ch_mstr_over_50_prog'] = "Yes";
						$data['ch_mstr_msg_prog'] = "Master docs must be purchased separately.";
					} else {
						$data['ch_mstr_over_50_prog'] = "No";
					}
				} else {
					$data['ch_mstr_msg_prog'] = "(Contact management for payment.)";
				}
			}
		}
		
		$fmts['ch_units_head_prog'] = array(
			'fmt_width' 	=> 255, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> '--', 
			'fmt_blanked_field' => '',
			'fmt_forced'	=> ''
		);
		$fmts['ch_units_foot_prog'] = array(
			'fmt_width' 	=> 255, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> '--', 
			'fmt_blanked_field' => '',
			'fmt_forced'	=> ''
		);
		
		if ($data['ca_const_phasing_type'] == 'C') {	// Contact developer
			// no fields are loaded except for footer.
			$data['ch_units_head_prog'] = "(First section is not required. See below.)";
			$data['ch_units_foot_prog'] = "Contact developer for all phasing information.";
			
		} elseif ($data['ca_const_phasing_type'] == 'N') {
			// load first section - not phased
			$data['ch_units_foot_prog'] = "(This section is not required. See above.)";
			$data['ch_units_a_prog'] = $data['ca_units_planned'];
			$data['ch_units_b_prog'] = $data['ca_units_conveyed'];
			$data['ch_units_c_prog'] = $data['ca_units_owner'];
			$data['ch_units_d_prog'] = $data['ca_units_investor'];
			$data['ch_units_e_prog'] = $data['ca_units_completed'] - $data['ca_units_conveyed'];
			
			if (!isset($data['ch_under_const'])) {
				$data['ch_units_f_prog'] = "(ukn)";
			} else {
				$data['ch_units_f_prog'] = $data['ch_under_const'];
			}
			if (!isset($data['ch_not_started'])) $data['ch_units_g_prog'] = "(ukn)";
			else $data['ch_units_g_prog'] = $data['ch_not_started'];
			
			if ($data['ca_units_planned'] == $data['ca_units_completed']) {
				$data['ch_units_h_prog'] = $data['ca_const_finished'];
			} else {
				$data['ch_units_h_prog'] = $data['ca_const_finished_future'];
			}
			
			if (!isset($data['ch_facilities_date']) || strlen($data['ch_facilities_date']) == 0) {
				if ($data['ca_facilities_complete'] == "Yes") {
					if ($data['ca_const_finished'] == "(Not completed.)") {
						$data['ch_units_i_prog'] = "(ukn)";
					} else {
						$data['ch_units_i_prog'] = $data['ca_const_finished'];
					}
				} else {				
					$data['ch_units_i_prog'] = "(ukn)";
				}
			} else {
				$data['ch_units_i_prog'] = $data['ch_facilities_date'];
			}

			if ($data['ca_const_finished_future'] == "(Contact developer.)") {
				$data['ch_units_h_prog'] = '';
				$data['ch_units_i_prog'] = '';
				$data['ch_units_msg1_prog'] = "(Contact developer.)";
			}
			
		} else {
			// Phasing type = 'Y'. Load second section - subject phase	
			$data['ch_units_head_prog'] = "(First section is not required. See below.)";
			$data['ch_units_foot_prog'] = "Only the subject unit's phase is shown. "
				. "Contact the developer if more info is required.";
				
			$data['ch_units_j_prog'] = $data['ord_home_phase'];
			if (!isset($data['subject_phase_planned']) || !is_numeric($data['subject_phase_planned'])) {
				$data['subject_phase_planned'] = "(ukn)";
			}
			if (!isset($data['subject_phase_conveyed']) || !is_numeric($data['subject_phase_conveyed'])) {
				$data['subject_phase_conveyed'] = "(ukn)";
			}
			if (!isset($data['subject_phase_owner']) || !is_numeric($data['subject_phase_owner'])) {
				$data['subject_phase_owner'] = "(ukn)";
			}
			if (!isset($data['subject_phase_investor']) || !is_numeric($data['subject_phase_investor'])) {
				$data['subject_phase_investor'] = "(ukn)";
			}
			if (!isset($data['subject_phase_completed']) || !is_numeric($data['subject_phase_completed'])) {
				$data['subject_phase_completed'] = "(ukn)";
			}
			
			if (!is_numeric($data['subject_phase_completed'])
			|| !is_numeric($data['subject_phase_conveyed'])) {
				$data['ch_units_o_prog'] = "(ukn)";
			} else {
				$data['ch_units_o_prog'] = 
					$data['subject_phase_completed'] - $data['subject_phase_conveyed'];
			}
			
			if (!isset($data['ch_under_const'])) $data['ch_units_p_prog'] = "(ukn)";
			else $data['ch_units_p_prog'] = $data['ch_under_const'];
			
			if (!isset($data['ch_not_started'])) $data['ch_units_q_prog'] = "(ukn)";
			else $data['ch_units_q_prog'] = $data['ch_not_started'];
			
			if ($data['ca_const_finished'] == "(Not completed.)") {
				$data['ch_units_r_prog'] = $data['ca_const_finished_future'];
			} else {
				$data['ch_units_r_prog'] = $data['ca_const_finished'];
			}
			
			if (!isset($data['ch_facilities_date']) || strlen($data['ch_facilities_date']) == 0) {
				if ($data['ca_facilities_complete'] == "Yes") {
					if ($data['ca_const_finished'] == "(Not completed.)") {
						$data['ch_units_s_prog'] = "(ukn)";
					} else {
						$data['ch_units_s_prog'] = $data['ca_const_finished'];
					}
				} else {				
					$data['ch_units_s_prog'] = "(ukn)";
				}
			} else {
				$data['ch_units_s_prog'] = $data['ch_facilities_date'];
			}
			
			if ($data['ca_const_finished_future'] == "(Contact developer.)") {
				$data['ch_units_r_prog'] = '';
				$data['ch_units_s_prog'] = '';
				$data['ch_units_msg2_prog'] = "(Contact developer.)";
			}
		} // end of phasing type is not "C" and not "N".
	} // end of unit counts for 22 & 76 & 92
		
	// Chase (22) ONLY
	if ($lend == 22) {
		// Q 3
		if (isset($data['ch_3'])) {
			$tst = strtolower($data['ch_3']);
			if (stripos($tst, "no") !== false || stripos($tst, "n/a") !== false || $tst == "0") {
				$data['ch_3'] = '(No buildings.)';
				$data['ch_3b'] = '';
			} elseif ($tst == "1" || stripos($tst, "one") !== false) {
				$data['ch_3'] = "1";
				$data['ch_3b'] = '';
			} else {
				$data['ch_3a_prog'] = "(See documents.)";
			}
		} else {
			$data['ch_3'] = "(not provided)";
		}
			
		// Q 6
		if ($data['ca_commercial_use'] == "No") {
			$data['ca_units_planned_non'] = '';				// not used elsewhere
			$data['ca_units_pct_non_residential'] = '';		// not used elsewhere
			$data['ca_non_residential_uses'] = '';			// not used elsewhere
		}
		
		// Unit counts - page 4				
		if ($data['ca_units_90_percent_conveyed'] == "Yes" 		// 39
	  	 && $data['ca_control_turned_over'] == "Yes"			// 40
		 && $data['ca_const_completed'] == "Yes"				// 42
		 && $data['ca_facilities_complete_master'] == "Yes") {	// 43	("n/a" is outputted as "Yes".)
			 
			// The unit counts section should be completely blanked
			$data['ch_units_head_prog'] = "(This section is not required.)";
			$data['ch_units_foot_prog'] = "(This section is not required.)";
			$data['ch_units_a_prog'] = "";
			$data['ch_units_b_prog'] = "";
			$data['ch_units_c_prog'] = "";
			$data['ch_units_d_prog'] = "";
			$data['ch_units_e_prog'] = "";
			$data['ch_units_f_prog'] = "";
			$data['ch_units_g_prog'] = "";
			$data['ch_units_h_prog'] = "";
			$data['ch_units_i_prog'] = "";
			$data['ch_units_j_prog'] = "";
			$data['subject_phase_planned'] = "";
			$data['subject_phase_conveyed'] = "";
			$data['subject_phase_owner'] = "";
			$data['subject_phase_investor'] = "";
			$data['subject_phase_completed'] = "";
			$data['ch_units_j_prog'] = "";
			$data['ch_units_o_prog'] = "";
			$data['ch_units_q_prog'] = "";
			$data['ch_units_r_prog'] = "";
			$data['ch_units_s_prog'] = "";
		} // end of blank unit counts
		
		// Page 5
		if (isset($data['ch_p5_3']) && $data['ch_p5_3'] == "No") {
			$data['ch_p5_3a'] = "";
			$data['ch_p5_3b'] = "";
			$data['ch_p5_3c'] = "";
			$data['ch_p5_3d'] = "";
		}
	} // end of Chase (22)
	
	// Chase (37) ONLY
	if ($lend == 37) {
		if ($data['ca_commercial_use'] == 'No') {
			$data['ca_units_planned_non'] = '';
			$data['ca_loan_bus_ownership'] = '';
		}
	}
	
	// Chase (76) ONLY
	if ($lend == 76) {
		// Blank questions that don't apply.
		if ($data['ca_commercial_use'] != 'Yes') {
			$data['ca_units_planned_non'] = '';
			$data['ca_units_pct_non_residential'] = '';
			$data['ca_non_residential_uses'] = '';
			$data['ch_2d'] = '';
			$data['ch_2d_text'] = '';
			$data['ca_loan_bus_ownership'] = '';
			$data['ca_loan_bus_text'] = '';
		}
		if (isset($data['ch_3'])) {
			$tst = strtolower($data['ch_3']);
			if (stripos($tst, "no") !== false || stripos($tst, "n/a") !== false || $tst == "0") {
				$data['ch_3'] = '(No buildings.)';
				$data['ch_3b'] = '';
			} elseif ($tst == "1" || stripos($tst, "one") !== false) {
				$data['ch_3'] = "1";
				$data['ch_3b'] = '';
			} else {
				$data['ch_3a_prog'] = "(See documents.)";
			}
		} else {
			$data['ch_3'] = "(not provided)";
		}	
		
		if ($data['ca_const_type'] == 'C') {
			if ($data['ca_const_substantial_rehab'] == 'Yes') {
				$data['ch_6b_prog'] = 'Full-Gut rehab.';
			} else {
				$data['ch_6b_prog'] = 'Non-Gut rehab.';	
			}	
		} else {
			$data['ca_const_previous_use'] = '';
		}

	} // end of Chase (76)

	// CMG Financial (64)
	if ($lend == 64) {
		// Top
		if (!isset($data['cmg_dev_owned'])
		|| strlen($data['cmg_dev_owned']) == 0
		|| !is_numeric($data['cmg_dev_owned']) ) {
//			die("Developer-owned units is not a number.");
			$data['cmg_dev_owned'] = '(ukn)';
		}
			
		if (strlen($data['ca_units_declarant_rented']) == 0
		|| !is_numeric($data['ca_units_declarant_rented']) ) {
//			die("The number of declarant-rented units on CA Settings 3 is not a number.");
			$data['ca_units_declarant_rented'] = '(ukn)';
		}
		
		if ($data['ca_units_declarant_rented'] == '(ukn)'	
		|| $data['cmg_dev_owned'] == '(ukn)') {
			$data['cmg_dev_vacant_prog'] = '(ukn)';
		} else {
			$vacant = $data['cmg_dev_owned'] - $data['ca_units_declarant_rented'];
			if ($vacant < 0) {
				$data['cmg_dev_vacant_prog'] = '--';
			} else {
				$data['cmg_dev_vacant_prog'] = $vacant;
			}
		}
		
		// Q16  (Changed from Q17 2019-06-22, individual field logic added 2019-07-05.)
		$txt = '';
		$ans = 'No';
		
		// verify SQ16f value and change to Yes/No
		if (!isset($data['cmg_16f']) 
		 || strlen($data['cmg_16f']) == 0
		 || !is_numeric($data['cmg_16f'])) {
		 	$data['cmg_16f'] = '';
		} elseif ($data['cmg_16f'] > 6) {
		 	$data['cmg_16f'] = 'Yes';
		} else {
		 	$data['cmg_16f'] = 'No';
		}
		
		// check the 17 fields and add to message if Yes or blank.
		$a = array();
		// 16a
		$a[] = array('ca_loan_securities', "Registered security");
		$a[] = array('ca_loan_promotion', "Promoted as an investment");
		// 16b
		$a[] = array('ca_loan_ineligible1', "Timeshare");
		$a[] = array('ca_loan_ineligible2',	"Hotel/Motel/Condotel");
					// hotel/motel
		$a[] = array('ca_const_multi_unit_deed', "Multi-unit deeds");
				// multi-unit dwellings		 
		$a[] = array('ca_loan_ineligible7',	"Houseboats");
					// houseboats
		$a[] = array('ca_loan_ineligible4', "Continuing care facility");
						// continuing care
		$a[] = array('ca_loan_ineligible6',	"Manufactured homes");
					// manufactured homes
		$a[] = array('ca_units_35_pct_non_residential', "More than 35% non-residential");	
		// 16c
		$a[] = array('ca_loan_seller_excesses', "Builder/developer seller excesses");
		// 16d
		$a[] = array('ca_facilities_required', "Mandatory memberships for 3rd party facilities");
		// 16e
		$a[] = array('ca_fin_non_incidental_YN', "Non-incidential income");
		$a[] = array('ca_loan_bus_ownership', "Association business ownership");
		// 16f
		$a[] = array('cmg_16f', "Months priority lien");
		// 16g
		$a[] = array('ca_lit_environment', "Environmental factors");
		// 16h
		$a[] = array('ca_loan_restricted_occupancy', "Restricted occupancy");
		$a[] = array('ca_rental_pool_mandatoryYN', "Mandatory rental pool");
		$a[] = array('ca_units_10_percent', "Exceeds single entity ownership limit");
		
		foreach ($a as $i => $d) {
			if (!isset($data[$d[0]])) {
				$txt .= "; No data for " . $d[1];
				if ($ans != "Yes") $ans = '';
			} else {
				$tst = $data[$d[0]];
				if ($tst == 'Yes') {
					$txt .= "; " . $d[1];
					$ans = 'Yes';
				} elseif ($tst != 'No') {
					$txt .= "; " . $d[1] . " is unknown";
					if ($ans != "Yes") $ans = '';
				}	
			}				
		} // end of foreach
		unset($a);
		
		if (strlen($txt) > 0) {
			$txt = trim($txt, "; ");
			if ($ans == 'Yes') $txt2 = 'Reason for "Yes" answer to Question 16:';
			else $txt2 = 'Reason Question 16 was left blank:';
			if (strlen($txt) < 80) $txt2 .= ' ';
			else $txt2 .= chr(10); 
			$txt = $txt2 . $txt . '.';
			$data['cmg_16_notes_prog'] = $txt;
			$fmts['cmg_16_notes_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 125, 
				'fmt_lines' 	=> 5, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question 16',
				'fmt_text'		=> ''
			);
		}
		$data['cmg_16_prog'] = $ans;
	} // end of CMG Financial (64)
		
	// Cornerstone (74)
	if ($lend == 74) {
		// C4a
		$val = 'Yes';
		$v = $data['ca_units_conveyed'] - $data['ca_units_declarant_rented'];
		if ($v / $data['ca_units_planned'] < .75) $val = 'No';
		if ($data['ca_units_90_percent_conveyed'] == 'Yes') $val = '';
  		$data['cor_C_4a_prog'] = $val;
  		
		// D1
		if ($data['ca_units_multiple_owned'] == "(Unknown)") $data['cor_D_1_prog'] = "(Unknown)";
			
		// E1
		if ($data['ca_loan_restricted_occupancy'] == 'Yes' || $data['ca_rental_pool_mandatory'] == 'Yes') {
			$data['cor_E_1_prog'] = 'Yes';
		} else {
			$data['cor_E_1_prog'] = 'No';
		}

		// E2
		if ($data['ca_rental_pool_mandatory'] == 'Yes') $data['cor_E_2_prog'] = 'No';
		elseif ($data['ca_rental_pool'] == 'Yes')		$data['cor_E_2_prog'] = 'Yes';
		else $data['cor_E_2_prog'] = 'No';

		// E5
		$val = 'Yes';
		if ($data['ca_loan_memberships'] == 'N') $val = 'No';
		elseif ($data['ca_facilities_ownership'] == 'Association'
 				|| $data['ca_facilities_ownership'] == '(n/a)')
 			$val = 'No';
 		$data['cor_E_5_prog'] = $val;
		// E8
		$txt = '';
		$tst1 = $data['ca_non_residential_uses'];
		$tst2 = $data['ca_facilities_list'];
		if ($data['ca_loan_ineligible7'] == 'Yes') $txt .= "Houseboats";		// houseboat community
		if (stripos($tst1, 'boat') !== false || stripos($tst2, 'boat') !== false)
			$txt .= ", Boat Docks/Slips";
		if (stripos($tst1, 'cabana') !== false || stripos($tst2, 'cabana') !== false)
			$txt .= ", Cabanas";
		if (stripos($tst1, 'hanger') !== false || stripos($tst2, 'hanger') !== false) 
			$txt .= ", Aircraft Hangers";
		$txt = trim($txt, ", ");
		
		if (strlen($txt) > 0) {
			$data['cor_E_8_prog'] = 'Yes';
			$data['cor_E_8a_prog'] = $txt;
			$fmts['cor_E_8a_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 63, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question E8',
				'fmt_text'		=> 'Describe the non-real estate items:'
			);
		} else {
			$data['cor_E_8_prog'] = 'No';
		}
		
		// F1
		$tst = $data['ca_asmt_range'];
		if (strlen($tst) > 10) {
			$tst = "$" . trim($tst);
			$tst = str_replace("to ", "to $", $tst);
			$data['cor_F_1_prog'] = $tst;
			$data['ca_asmt_range'] = '';
		} else {
			$data['ca_asmt_range'] = str_replace("$", "", $data['ca_asmt_range']);
		}
		
		// F6
		if ($data['ca_has_master_YN'] == 'No') {
			$data['ca_master_name'] = '';
			$data['mstr_mgmt_company'] = '';
			$data['cor_F_6c_prog1'] = '';
			$data['cor_F_6c_prog2'] = '';
			$data['cor_F_6c_prog3'] = '';
		} else {
			if ($data['ca_master_balances'] == 'Y') {
				if ($data['ca_closing_mstr_pmt'] == 0) {
					$data['cor_F_6c_prog1'] = "(Varies)";
				} else {
					$data['cor_F_6c_prog1'] = "$" . number_format(data['ca_closing_mstr_pmt'],2);
				}
				$mint = $data['ca_closing_mstr_pmt'];
				if (array_key_exists($mint, $aryInt)) $data['cor_F_6c_prog2'] = $aryInt($mint); 
				else $data['cor_F_6c_prog2'] = "(ukn)"; 
			} else {
				$data['cor_F_6c_prog1'] = "(ukn)";
				$data['cor_F_6c_prog2'] = "(ukn)";
				$data['cor_F_6c_prog3'] = "(Contact Master.)";
			}	
		}

		// F 12
		if ($data['ca_fin_reserves_2_sigs'] == "Yes" || $data['ca_fin_reserves_transfers'] == "Yes") {
			$data['cor_F_12_prog'] = 'Yes';
		} else {
			$data['cor_F_12_prog'] = 'No';
		}

		// F 15
		if ($data['ca_fin_reserves_study'] == "No") {
			$data['cor_F_15_prog'] = "No";
		} else {
			$v = $data['ca_fin_last_reserves_study'];
			if (!is_numeric($v)) $data['cor_F_15_prog'] = "Yes";
			$y = date('Y', time());
			if (($y - $v) > 3) $data['cor_F_15_prog'] = "No";
			else $data['cor_F_15_prog'] = "Yes";
		}
			
		// Section G - Not printed unless conditions are met.
		if ($established) {
			// blank this section
			$data['cor_G_1_prog'] = '';
			$data['cor_G_1_msg_prog'] = "";
			$data['cor_G_2'] = '';
			$data['cor_G_2a'] = '';
			$data['cor_G_3'] = '';
			$data['ca_const_first_sale'] = '';
			$data['cor_G_5_prog'] = '';
			$data['ca_const_400_or_less'] = '';
			$data['ca_loan_seller_excesses'] = '';
			$data['cor_G_7_prog'] = '';
		
		} else {
			// is project phased?
			if ($data['ca_const_phasing_legal'] == 'N') {
				$data['cor_G_1_msg_prog'] = "This project was not phased.";
				$data['cor_G_1_prog'] = "";
				$data['cor_G_2'] = '';
				$data['cor_G_2a'] = '';
				$data['cor_G_3'] = '';
				
			} elseif ($data['ca_const_phasing_type'] == 'N') {
				$data['cor_G_1_msg_prog'] = "Project no longer subject to phasing.";
				$data['cor_G_1_prog'] = "";
				$data['cor_G_2'] = '';
				$data['cor_G_2a'] = '';
				$data['cor_G_3'] = '';
			} else {
				$data['cor_G_1_prog'] = $data['ord_home_phase'];
			}
			if ($data['ca_units_planned'] == $data['ca_units_conveyed']) {
				$data['cor_G_5_prog'] = "(All units sold.)";
			} else {
				$data['cor_G_5_prog'] = "(Contact developer for this info.)";
			}
			$fmts['cor_G_1_msg_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 40, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);
			$fmts['cor_G_5_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 40, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);
			if ($data['ca_loan_seller_excesses'] == '(Unknown)') {
				$data['cor_G_7_prog'] = "(Contact developer.)";
			}
		} // end of new construction
	} // end of Cornerstone (74)


	// Covis (162)
	if ($lend == 162) {
		// blank or load fields for New Construction Addendum
		if ($data['ca_control_turned_over'] == 'No'
		 && $data['ca_units_90_percent_conveyed'] == 'No'
		 && $data['ca_const_phasing_type'] == 'Y') {
			// load the extra signature fields
			$data['signature_name2'] = $data['signature_name'];
			$data['signature_title2'] = $data['signature_title'];
			$data['signature_email2'] = $data['signature_email'];
			$data['signature_phone2'] = $data['signature_phone'];
			$data['ReportDate2'] = $data['ReportDate'];
			// copy const start date
			$data['covc_NC_8b_prog'] = $data['ca_const_started'];
			if ($data['ca_const_finished_future'] == '(n/a)') { 
				$data['ca_const_finished_future'] = "(Completed)";
			}
			$data['covc_NC_dev'] = 'Contact Developer';
			
		} else {
			// clear the unneeded fields
			$data['ord_home_phase'] = '';
			$data['covc_NC_2'] = '';
			$data['covc_NC_3'] = '';
			$data['ca_rules_refusal'] = '';
			$data['covc_NC_4a'] = '';
			$data['ca_loan_seller_excesses'] = '';
			$data['covc_NC_6'] = '';
			$data['covc_NC_7'] = '';
			$data['covc_NC_8b_prog'] = '';
			$data['covc_NC_8c'] = '';
			$data['covc_NC_dev'] = '';
			$data['ca_const_finished_future'] = '';
		} // end of not new			
	} // end of Covis (162)
	
	
	// Directors Mortgage (71)
	if ($lend == 71) {
		// Q13
		$u = $data['ca_specific_uses'];
		if ($u == "R") {
			$txt = "No";
		} else {
			$p = intval($data['ca_units_planned']);
			$r = intval($data['ca_units_planned_non']);
			if ($p > 0) {
				if ($r/$p > 0.2) $txt = 'Yes';
				else $txt = 'No';
			}
		}
		$data['dir_prog_13'] = $txt;
		
		// Q15
		$val = true;
		$p = intval($data['ca_units_planned']);
		$c = intval($data['ca_units_conveyed']);
		if ($p == 0) 									$val = false;
		elseif ($c/$p < 0.9) 							$val = false;
		if ($data['ca_const_completed_all'] != "Yes") 	$val = false;
		if ($data['ca_const_phasing_type'] != "N") 		$val = false;
		if ($data['ca_facilities_sole_use'] != "Yes")	$val = false;
		if ($val) $data['dir_prog_15'] = "Yes";
		else $data['dir_prog_15'] = "No";
		
		// Q20
		if ($data['ca_ins_flood_reqd'] == "No") {
			$data['dir_prog_20'] = "Yes";
		} elseif ($data['ca_ins_reporting'] == "I") {
			$f = $data['ca_ins_flood_coverage'];
			if ($f == "NFIP" || $f == "100") $data['dir_prog_20'] = "Yes";
			else $data['dir_prog_20'] = "No";
		}
	} // end of Directors Mortgage (71)
	
	// Everbank (77)
	if ($lend == 77) {
		if ($data['ca_fin_delinq_60_count'] == 0) {
			$data['ecf_7C_prog'] = 'No';
			$data['ecf_7Cb_prog'] = '';
		} else {
			$data['ecf_7C_prog'] = 'Yes';
			$data['ecf_7Cb_prog'] = $data['ca_fin_delinq_60_count'];
		}
		if ($data['ca_loan_foreclosure_months'] == "None") {
			$data['ca_loan_foreclosure_months']	= '';
		}	
		if ($data['ca_units_pct_non_residential'] == "None") {
			$data['ca_units_pct_non_residential']	= '';
		}	
		if ($data['ca_units_declarant_rented'] == 0) {
			$data['ca_units_declarant_rented']	= '';
		}	
	}
	
	// Fairway Mortgage (29)
	if ($lend == 29) {
		// Blank out phase grid if criteria are met.
		$sold = $data['ca_units_conveyed'] / $data['ca_units_planned'];
		if (!$sold < .9 
		 && $data['ca_facilities_complete'] == "Yes"
		 && $data['ca_control_turned_over'] == "Yes") {
			$data['subject_phase_home_phase'] = '';
			$data['ca_const_first_sale'] = '';
			$data['subject_phase_contract_project'] = '';
		} else {
			$data['subject_phase_home_phase']	= $data['ord_home_phase'];
			$data['subject_phase_planned_project'] = $data['ca_units_planned'];
			$data['subject_phase_conveyed_project'] = $data['ca_units_conveyed'];
			$data['subject_phase_primary_project'] = $data['ca_units_primary'];
			$data['subject_phase_secondary_project'] = $data['ca_units_secondary'];
			$data['subject_phase_investor_project'] = $data['ca_units_investor'];
		}	
	}
	
	
	// Fairway Mortgage (168)
	if ($lend == 168) {
		
		// Q 7
		// There is no difference between IsNewConstruction here and NewProject() in ApproveOrder.
		if (IsNewConstruction()) {
			$a = array('fw_7b', 'fw_7g', 'fw_7h', 'fw_7i', 'subject_phase_planned',
				'subject_phase_primary', 'subject_phase_secondary', 'subject_phase_investor');
			foreach($a as $f) {
				if (!isset($data[$f])) $data[$f] = '';
			}
			if ($data['ca_const_phasing_type'] == 'C') {
				// just load the message
				$msg = "Contact the Developer for this information.";
			} else {
				// load the totals line
				$msg = "This project is not phased.";
				$data['fw_7c_progT'] = $data['ca_units_planned'];
				$data['fw_7d_progT'] = $data['ca_units_primary'];
				$data['fw_7e_progT'] = $data['ca_units_secondary'];
				$data['fw_7f_progT'] = $data['ca_units_investor'];
				$data['fw_7g_progT'] = $data['fw_7g'];
				$data['fw_7h_progT'] = $data['fw_7h'];
				$data['fw_7i_progT'] = $data['fw_7i'];
			
				if ($data['ca_const_phasing_type'] == 'Y') {
					// load the phase fields
					$msg = "Only Subject Phase is shown. Contact the Developer for further information.";
					$data['fw_7a_prog'] = $data['ord_home_phase'];
					$data['fw_7c_progP'] = $data['subject_phase_planned'];
					$data['fw_7d_progP'] = $data['subject_phase_primary'];
					$data['fw_7e_progP'] = $data['subject_phase_secondary'];
					$data['fw_7f_progP'] = $data['subject_phase_investor'];
					$data['fw_7g_progP'] = $data['fw_7g'];
					$data['fw_7h_progP'] = $data['fw_7h'];
					$data['fw_7i_progP'] = $data['fw_7i'];
					$data['fw_7g_progT'] = "(ukn)";
					$data['fw_7h_progT'] = "(ukn)";
					$data['fw_7i_progT'] = "(ukn)";				}
			}
			// set the message format
			$data['fw_7_msg_prog'] = $msg;
			$fmts['fw_7_msg_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);
		} // end of IsNewConstruction() is true
		
		// Q26
		if ($data['ca_rental_short_term'] == 'No') {
			$a = array('ca_rental_desk', 'hotel_phone', 'hotel_maid', 'hotel_room_service',
				'ca_rules_changes_int', 'ca_rental_pool_mandatory', 'ca_rental_pool_voluntary');
			foreach($a as $f) {
				$data[$f] = '';
			}
		}
		
		// Q29
		if ($data['ca_units_planned'] < 21) {
			$a = array('ca_fin_separate_accts', 'ca_fin_bank_stmts', 'cam_separate_accounts',
				'ca_mgmt_cam_reserves', 'ca_fin_reserves_2_sigs');
			foreach($a as $f) {
				$data[$f] = '';
			}
		}
	} // end of Fairway (168)
	
	// Finance of America
	$rpt = $lend;
	if ($rpt == 35 || $rpt == 36 || $rpt == 49) {
		if ($data['ca_const_phasing_type'] != "Y") {
			$data['subject_phase_planned'] = "(n/a)";
		}
	
		if ($rpt == 49) {
			if ($data['ca_units_declarant'] == 0) {
				$data['fofha_3e_project'] = '(n/a)';
			} else {
				$data['fofha_3e_project'] = 'Contact developer.';
			}
			if ($data['ca_const_phasing_type'] == "Y") {
			 	$txt = $data['subject_phase_declarant'];
			 	if ($txt > '' && is_numeric($txt) && $txt == 0) $data['fofha_3e_phase'] = '(n/a)';
				else $data['fofha_3e_phase'] = 'Contact developer.';
			}
		} // end of 49 only
	} // end of Finance of America
	
	// First National Bank of PA (160)
	if ($lend == 160) {
		$data['fnpp_2_prog'] = 'No';
		$a = array(
			'ca_loan_ineligible2',
			'ca_rental_daily',
			'hotel_bellman',
			'hotel_registration',
			'hotel_phone',
			'hotel_maid',
			'hotel_shortterm',
			'ca_rental_pool_mandatoryYN',
			'ca_loan_ineligible6',
			'ca_loan_ineligible1',
			'ca_loan_ineligible7',
			'ca_is_co_op',
			'ca_is_condo',
			'ca_land_ownership_leasehold',
			'ca_fin_non_incidental_YN'
		);
		foreach($a as $v) {
			if ($data[$v] == "Yes") {
				$data['fnpp_2_prog'] = 'Yes';
				break;
			}
		}
		unset($a);
	} // end of First National Bank of PA (160)
	
	// Freedom Mortgage (both full & limited)
	if ($lend == 25 || $lend == 27) {
	
		// Special for CMI.
		if ($data['cam_id'] == 12) {
			$data['cam_phone_main'] 	= $data['signature_phone'];
			$data['cam_primary_name']	= $data['signature_name'];
			$data['cam_primary_email']	= $data['signature_email'];
		}
		
		// 4a to 4c - Clear if not conversion.
		if ($data['ca_const_type'] == 'N') {
			$data['ca_const_finished'] = '';
			$data['ca_const_substantial_rehab'] = '';
		}
		
		// 8a to 8b - 6 months assessments
		if ($data['ca_loan_foreclosure_months2'] == '0-6') {
			$data['ca_loan_foreclosure_months'] = '';
			$data['ca_loan_foreclosure_notes'] = '';
		}
		
		// 10a - Clear if it doesn't apply
		if ($data['ca_fin_non_incidental_YN'] == 'N') $data['ca_fin_non_incidental_amt'] = '';
		
		// 12c - Split Ownership: Timeshare, Common Interest Apt, blackouts, mandatory rental pool
		if ($data['ca_loan_ineligible1'] == "Yes"  			// occupancy restriction
		||	$data['ca_loan_ineligible2'] == "Yes"			// timeshare
		||	$data['ca_loan_ineligible4'] == "Yes"			// common-interest apartment
		||	$data['ca_rental_required']  == "Yes"			// required rental
		||  $data['ca_rental_pool_mandatory'] == "Yes") {	// mandatory rental pool
			$data['ffpro_12c'] = "Yes";
		} else {
			$data['ffpro_12c'] = "No";
		}
		
		// 12i - Non-Incidental (Field ca_fin_non_incidental_YN already in use.)
		$data['ffpro_12i'] = $data['ca_fin_non_incidental_YN'];
		
		// 12j - Litigation  (Only applies to Limited)
		//	(Field ca_lit_any already being used.)
		if ($lend == 27) {
			$data['ffpro_12j'] = $data['ca_lit_any'];
		}
		
		// 12l - Non-conforming land use.
		if ($data['ca_land_use_conforming'] == "Yes" 
		&& $data['ca_land_use_no_rebuild'] == "Yes") {
			$data['ffpro_12l'] = "Yes";
		} else {
			$data['ffpro_12l'] = "No";
		}

		// 12 (no letter)
		if (   $data['ca_loan_ineligible2'] 	== "Yes" 
			|| $data['ca_loan_securities'] 		== "Yes" 
			|| $data['ffpro_12c'] 				== "Yes" 
			|| $data['ca_loan_seller_excesses'] == "Yes"
			|| $data['ca_facilities_required'] 	== "Yes" 
			|| $data['ca_loan_ineligible5'] 	== "Yes"
			|| $data['ff_12g'] 					== "Yes" 
			|| $data['ca_loan_ineligible4'] 	== "Yes"
			|| $data['ffpro_12i']				== "Yes" 
	// j&k are not on Full
			|| $data['ffpro_12l'] 				== "Yes" 
			|| $data['ff_12m'] 					== "Yes"
			|| $data['ff_12n'] 					== "Yes"
			|| $data['ff_12o'] 					== "Yes" ) {
			
			$ff_12 = "Yes";
		} else {
			$ff_12 = "No";
		}
		
		// Limited only
		if ($lend == 27) {		
			if ($data['ffpro_12j'] == "Yes" 
			|| $data['ca_legal_lien_priority_more_than_6'] == 'Yes') {
				$ff_12 = "Yes";
			}
		}
		$data['ffpro_12'] = $ff_12;
	} // end of Freedom Mortgage
	
	// Special for Guild HOA/Condo (9)
	if ($lend == 9) {
		// blank master name if it does not apply.
		if ($data['ca_has_master_YN'] == 'No') $data['ca_master_name'] = '';
		
		// Adjust/set values for Q7.
		$val = $data['ca_const_phasing_type'];
		if ($val == 'C') {
			$data['gc_7_prog'] = '';
			$data['ca_const_phasing_units'] = '';
		} elseif ($val == 'N') {
			$data['gc_7_prog'] = 'No';
			$data['ca_const_phasing_units'] = '';
		} else {
			$val = $data['ca_const_phasing_units'];
			if ($val == "(n/a)" || $val == 0) {
				$data['gc_7_prog'] = 'No';
				$data['ca_const_phasing_units'] = '';
			} else {
				$data['gc_7_prog'] = 'Yes';
			}
		}			
				
		// blank/load appropriate fields for established/not.
		if ($established) {
			$data['phases_est_prog'] = $data['ca_const_phasing_num'];
			$data['planned_est_prog'] = $data['ca_units_planned'];
			$data['conveyed_est_prog'] = $data['ca_units_conveyed'];
			$data['owner_est_prog'] = $data['ca_units_owner'];
			$data['investor_est_prog'] = $data['ca_units_investor'];
			
			$data['ord_home_phase'] = '';
			$data['gc_1b'] = '';
			$data['ca_const_phasing_msg'] = '';
			$data['ca_const_first_sale'] = '';
			$data['planned_new_prog'] = '';
			$data['conveyed_new_prog'] = '';
			$data['primary_new_prog'] = '';
			$data['secondary_new_prog'] = '';
			$data['investor_new_prog'] = '';
			
		} else {
			// not established - copy values to _prog fields, then blank regular ones.
			$data['planned_new_prog'] = $data['ca_units_planned'];
			$data['conveyed_new_prog'] = $data['ca_units_conveyed'];
			$data['primary_new_prog'] = $data['ca_units_primary'];
			$data['secondary_new_prog'] = $data['ca_units_secondary'];
			$data['investor_new_prog'] = $data['ca_units_investor'];

			$data['phases_est_prog'] = '';
			$data['planned_est_prog'] = '';
			$data['conveyed_est_prog'] = '';
			$data['owner_est_prog'] = '';
			$data['investor_est_prog'] = '';
			$data['gc_1a_6'] = '';

			if ($data['ca_const_phasing_type'] == 'Y') {
				$data['ca_const_phasing_msg'] = '';
			} else {
				$data['ord_home_phase'] = '';
				$data['gc_1b'] = '';
			}
		}
	}
	
	// Special for Guild (66)
	// Prefixes were changed from gc_ to gulr_ 12/10/2020
	if ($lend == 66) {
		// Q9 (changed from Q8 on 4/12/22)
		$txt = '';
	    if ($data['ca_loan_ineligible7'] == 'Yes') 	$txt .= "Houseboats, ";
//	    if ($data['ca_loan_securities'] == 'Yes') 	$txt .= "Investment Security ";
	    if ($data['ca_loan_ineligible6'] == 'Yes')	$txt .= "Manufactured Housing, ";
   		if ($data['ca_loan_ineligible1'] == 'Yes') 	$txt .= "Timeshare, ";
	    if ($data['ca_loan_ineligible3'] == 'Yes') 	$txt .= "Common-Interest Apartment, ";
	    if ($data['ca_loan_ineligible4'] == 'Yes')	$txt .= "Assisted Living, ";
	    if ($data['ca_type'] == 'P') 				$txt .= "PUD, ";
	    if ($data['ca_type'] == 'O') 				$txt .= "Co-op";
 		$txt = trim($txt, ', ');
 		if (strlen($txt) == 0) {
 			$data['gulr_9a_prog'] = "No";
 		} else { 
 			$data['gulr_9a_prog'] = "Yes";
 			$data['gulr_9b_prog'] = $txt;
			$fmts['gulr_9a_prog'] = array(
				'fmt_width' 	=> 69, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '--', 
				'fmt_blanked_field' => '',
				'fmt_forced'	=> ''
			);
 		}
		 		
 		// Q4 (Changed from Q3 on 4/12/22)
 		// prefix was changed from gc_ to gulr_
/*
IF(NOT ca_relationship = 'S', YN_NA_Yes(ca_facilities_complete),
  IF(ca_facilities_complete = 'N' OR ca_master_facilities = 'N', 'No', 
    IF(ca_facilities_complete = 'Y' AND ca_master_facilities = 'Y', 'Yes',
      IF(ca_facilities_complete = "A" AND ca_master_facilities = 'Y', 'Yes', '')))) 
AS ca_facilities_complete_master,
*/
 		$msg = '';
 		$yr = '';
 		$ans = "Yes";
 		$fac = $data['ca_facilities_complete_master'];
 		$own = $data['ca_facilities_ownership'];
 		
 		if ($fac == 'No') {
 			$ans = "No";
 		} elseif (strpos($own, "Developer") !== false
 			   || strpos($own, "Other") !== false) {
 			$ans = "No";
		} elseif (strlen($fac) == 0 || $fac == "(Ukn)") {
	 		$ans = '';
	 		$data['gulr_4_ukn_prog'] = "(unknown)";
	 	}
 		$data['gulr_4_prog'] = $ans;
 		
	} // end of Guild (66)
	
	// Special for Home Partners of America (110)
	if ($lend == 110) {
		// payment address
		$cam = $data['cam_id'];
		if ($cam == 8) {	// HMC
			$data['hpa_pmt_addr'] 	= "PO Box 740601";
			$data['hpa_pmt_city'] 	= "Atlanta";
			$data['hpa_pmt_state'] 	= "GA";
			$data['hpa_pmt_zip'] 	= "30374-0601";
			$data['hpa_pmt_name'] 	= "Hawthorne Management";
			$data['hpa_pmt_email'] 	= "admin@hawthornemgmt.com";
			$data['hpa_pmt_phone'] 	= "(704) 377-0114";
			$data['hpa_pmt_fax'] 	= "(704) 347-4475";
		}
		if ($cam == 12) {	// CMI
			$data['hpa_pmt_addr'] 	= "PO Box 60092";
			$data['hpa_pmt_city'] 	= "City of Industry";
			$data['hpa_pmt_state'] 	= "CA";
			$data['hpa_pmt_zip'] 	= "91716";
			$data['hpa_pmt_name'] 	= "CMI Accounts Receivable";
			$data['hpa_pmt_email'] 	= "AR@communitymgt.com";
			$data['hpa_pmt_phone'] 	= "(503) 233-0300";
			$data['hpa_pmt_fax'] 	= "(503) 233-8884";
		}
		if ($cam == 495) {	// PMC
			$data['hpa_pmt_addr'] 	= "PO Box 740603";
			$data['hpa_pmt_city'] 	= "Atlanta";
			$data['hpa_pmt_state'] 	= "GA";
			$data['hpa_pmt_zip'] 	= "30374-0603";
			$data['hpa_pmt_name'] 	= "Premier Management";
			$data['hpa_pmt_email'] 	= "admin@premiermanagementnc.com";
			$data['hpa_pmt_phone'] 	= "(910) 679-3012"; 
			$data['hpa_pmt_fax'] 	= "(888) 799-7626";
		}

		// Total Payment
		$asmt = floatval(str_replace(",", "", $data['ord_asmt_pmt']));
		$addl = floatval(str_replace(",", "", $data['addl_pmt_amt_blank']));
		$mstr = floatval(str_replace(",", "", $data['mstr_pmt_amt_blank']));
		$spcl = floatval(str_replace(",", "", $data['spcl_pmt_amt_blank']));
		$mstr_text1 = $data['mstr_pmt_amt_text'];
		$mstr_text2 = $data['mstr_pmt_amt_text_short'];
		$spcl_text = $data['spcl_pmt_amt_text'];
		$addl_text = $data['addl_pmt_amt_text'];
		
		$build = false;
		if ($spcl_text != "(n/a)" || $addl_text != "(n/a)"
		 || $mstr_text1 == "(Contact Master.)" || $mstr_text2 == "(ukn)") {
			$build = true;
		}
		
		$int = $data['ord_asmt_int'];
		if ($mstr > 0 && $data['ord_mstr_int'] != $int) {
			$build = true;
		} elseif ($spcl > 0 && $data['ord_spcl_int'] != $int) {
			$build = true;
		} elseif ($addl > 0 && $data['ord_addl_int'] != $int) {
			$build = true;
		}
		
		if ($build) {
			$data['hpa_29_prog'] = "(See Std. Report)";
		} else {
			$data['hpa_29_prog'] = "$" . number_format($asmt + $mstr, 2);
		}
		$fmts['hpa_29_prog'] = array(
			'fmt_type'		=> 1,
			'fmt_width' 	=> 20, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> '',
			'fmt_blanked_field'	=> '', 
			'fmt_forced'	=> '',
			'fmt_title'		=> "Payment Information",
			'fmt_text'		=> ""
		);
		
		// transfer fees
		// This requires getting data from orders record not in Lender Data.
		$conn2 = ConnectDB();
		$sql = 'SELECT ord_capital_amt, ord_capital_desc, ord_deposit_amt, ord_deposit_desc '
			. 'ord_deposit_desc, ord_fixed_amt, ord_fixed_desc, ord_admin_xfer_amt '
			. 'FROM orders WHERE ord_id = ' . $data['ord_id'];
		$qry = mysqli_query($conn2, $sql);
		if (!$qry) {
			trigger_error('Failed to retrieve closing amounts for Home Partners order ' 
				. $data['ord_id']
				. ":\n  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql . "\n");
			$badquery = true;
		} else if (mysqli_num_rows($qry) == 0) {
			$badquery = true;
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$badquery = false;
			mysqli_free_result($qry);
		}
				
		if ($badquery) {
			$data['hpa_32a_prog'] = "(error)";
			$data['hpa_32b_prog'] = "(error)";
			$data['hpa_32c_prog'] = "(error)";
			$data['hpa_32f_prog'] = "(error)";
		} else {
			$total_cap = 0;
			$total_init = 0;
			$total_other = 0;
			
			if (stripos($ord_capital_desc, 'capital') !== false
			 || stripos($ord_capital_desc, 'reserve') !== false) {
				$total_cap = $total_cap + $ord_capital_amt;
			} elseif (stripos($ord_capital_desc, 'initiation') !== false) {
				$total_init = $total_init + $ord_capital_amt;
			} else {
				$total_other = $total_other + $ord_capital_amt;
			}
			if (stripos($ord_deposit_desc, 'capital') !== false
			 || stripos($ord_deposit_desc, 'reserve') !== false) {
				$total_cap = $total_cap + $ord_deposit_amt;
			} elseif (stripos($ord_deposit_desc, 'initiation') !== false) {
				$total_init = $total_init + $ord_capital_amt;
			} else {
				$total_other = $total_other + $ord_deposit_amt;
			}
			if (stripos($ord_fixed_desc, 'capital') !== false
			 || stripos($ord_fixed_desc, 'reserve') !== false) {
				$total_cap = $total_cap + $ord_fixed_amt;
			} elseif (stripos($ord_fixed_desc, 'initiation') !== false) {
				$total_init = $total_init + $ord_capital_amt;
			} else {
				$total_other = $total_other + $ord_fixed_amt;
			}
			if ($ord_admin_xfer_amt > 0) 
				$data['hpa_32a_prog'] = number_format($ord_admin_xfer_amt,2);
			else $data['hpa_32a_prog'] = "--";
			if ($total_init > 0) 
				$data['hpa_32b_prog'] = number_format($total_init, 2);
			else $data['hpa_32b_prog'] = "--";
			if ($total_cap > 0) 
				$data['hpa_32c_prog'] = number_format($total_cap, 2);
			else $data['hpa_32c_prog'] = "--";
			if ($total_other > 0) 
				$data['hpa_32f_prog'] = number_format($total_other, 2);
			else $data['hpa_32f_prog'] = "--";
		} // end of good query
		
		$sql = 'SELECT prod_retail FROM products '
			.	'WHERE prod_cam = ' . $data['cam_id']
			.	' AND prod_type = "Disclosure"';
		$qry = mysqli_query($conn2, $sql);
		if (!$qry) {
			trigger_error("Failed to retrieve Disclosure price for Home Partners order "
				. $data['ord_id'] . ":\n  Error: " . mysqli_error($conn2) 
				. "\n  SQL: " . $sql . "\n");
			$data['hpa_32e_prog'] = "(error)";
		} elseif (mysqli_num_rows($qry) == 0) {
			$data['hpa_32e_prog'] = "(error)";
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_row($qry);
			$data['hpa_32e_prog'] = number_format($row[0], 2);
			mysqli_free_result($qry);
		}
		mysqli_close($conn2);
		
		// amenities
		$t = $data['ca_facilities_list'];	// contains complete list, including "others".
		if (strlen($t) > 0 && $t != "(None)") {
			if (stripos($t, "swimming pool") !== false) {
				$t = str_ireplace('swimming pool', '',$t);
				$data['hpa_37a_prog'] = "Yes";
			}
			if (stripos($t, "exercise room") !== false) {
				$t = str_ireplace('exercise room', '',$t);
				$data['hpa_37b_prog'] = "Yes";
			}
			if (stripos($t, "health club") !== false) {
				$t = str_ireplace('health club', '',$t);
				$data['hpa_37b_prog'] = "Yes";
			}
			if (stripos($t, "club house") !== false) {
				$t = str_ireplace('club house', '',$t);
				$data['hpa_37c_prog'] = "Yes";
			}
			if (stripos($t, "food court") !== false) {
				$t = str_ireplace('food court', '',$t);
				$data['hpa_37c_prog'] = "Yes";
			}
			$t = str_replace(', , ', ', ', $t);
			$t = trim($t, ', ');
			if (strlen($t) > 0) {
				$data['hpa_37d_prog'] = 'Yes';
				$data['hpa_37d_list_prog'] = $t;
				$fmts['hpa_37d_list_prog'] = array(
					'fmt_type'		=> 2,
					'fmt_width' 	=> 25, 
					'fmt_lines' 	=> 1, 
					'fmt_blanked' 	=> '',
					'fmt_blanked_field'	=> '', 
					'fmt_forced'	=> '',
					'fmt_title'		=> "Other Amenities/Facilities",
					'fmt_text'		=> ""
				);
			}  // end of there are other facilities
		} // end of facilities not = "(None)"
		
	} // end of Home Partners (110)
	
	
	// Special for Homestreet (All) 21, 23, 24
	// Completes checkboxs at top of their first page.
	if ($lend == 21 || $lend == 23 || $lend == 24) {
			
		if (array_key_exists('ord_lender_spcl_data', $data)) {
			if (stripos($data['ord_lender_spcl_data'], "homestreet") !== false
			|| stripos($data['ord_lender_spcl_data'], "home street") !== false) {
				$data['is_homestreet'] = 'Yes';
			} elseif (stripos($data['ord_lender_spcl_data'], "wms series") !== false) {
				$data['is_homestreet'] = 'No';
			}
		}
	}
	
	// Special for Homestreet (23) Fannie Mae Limited Review for Attached Established Condos.
	// Builds correct answers for Question 2.
	if ($lend == 23) {
		if ($data['ca_loan_ineligible2'] == "Yes"		// hotel/motel
		 || $data['ca_loan_ineligible1'] == "Yes"		// timeshare
		 || $data['ca_rental_pool'] == "Yes"		
		 || $data['ca_loan_restricted_occupancy'] == "Yes") {
			$data['hs_2a_prog'] = "Yes";
		} else {
			$data['hs_2a_prog'] = "No";
		}
		if ($data['ca_loan_deed_or_resale'] == "Yes"
		 || $data['ca_land_ownership'] != 'F') {
			$data['hs_2b_prog'] = "Yes";
		} else {
			$data['hs_2b_prog'] = "No";
		}
		
		// hs_2c and hs_2d are required special questions.
		
		if ($data['hs_2a_prog'] == "Yes" 
		 || $data['hs_2b_prog'] == "Yes"
		 || $data['hs_2c'] == "Yes"
		 || $data['hs_2d'] == "Yes"
		 || $data['ca_fin_non_incidental_YN'] == "Yes"
		 || $data['ca_loan_ineligible4'] == "Yes"
		 || $data['ca_loan_ineligible9'] == "Yes") {
			$data['hs_2_prog'] = "Yes";
		} else {
			$data['hs_2_prog'] = "No";
		}
	} // end of Homestreet (23)
	
	// Special for HUD 9991 (115)
	// Build/blank fields for Section 3 and Section 4 according to the
	//	the settings of HUD_Section3 && HUD_Section4.
	if ($lend == 115) {
		// As of 5/21/2021, all Section 3 fields print. Section 4 fields
		//	only print if HUD_Section4 = 'Y'.
		
		// for Section 3:
		$t = $data['signature_name'];
		$t = str_ireplace('Dept.', ' ', $t);
		$t = trim($t);
		$data['huds_name_title'] = $t . ", " . $data['signature_title'];
		$fmts['huds_name_title'] = array(
			'fmt_type'		=> 2,
			'fmt_width' 	=> 80, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> '',
			'fmt_blanked_field'	=> '', 
			'fmt_forced'	=> '',
			'fmt_title'		=> "",
			'fmt_text'		=> ""
		);
		
		$occupied = $data['ca_units_primary'] + $data['ca_units_secondary'];
		$cmplt = $data['ca_units_completed'];
		$totl = $cmplt - $occupied;
		$data['huds_3a_3i_prog'] = $occupied;
		$data['huds_3a_3ii_prog'] = $totl;
		
		if ($data['ca_units_planned'] > $data['ca_units_completed']) {
			$t = $data['comments'];
			if (strlen($t) > 0) $t .= chr(13) . chr(10);
			$t .= "There are units in this association that are planned but have not been completed. "
				. "The number of non-owner-occupied units shown in Section 3 Question 3.1.3.ii, is computed "
				. "based upon the number of units completed minus the number of owner-occupied units.";
			$data['comments'] = $t;
		}
		
		$f = $data['ca_const_finished'];
		if (strlen($f) == 0) $f == "(unknown)";
		if (!is_numeric($f)) {
			$data['huds_3c_3_prog'] = 'Yes';
		} else {
			$y = date('Y', time());
			if ($y > $f) $data['huds_3c_3_prog'] = 'No';
			else $data['huds_3c_3_prog'] = 'Yes';
		}
						
		if ($data['HUD_Section4'] == 'N') {
			// blank fields not to be printed
			$a = array(
				"huds_4a_1",
				"ca_loan_ineligible9",
				"ca_control_turned_over",
				"huds_4b_1",
				"ca_fin_separate_accts",
				"huds_4b_3",
				"huds_4b_4",
				"huds_4b_5a",
				"huds_4b_5b",
				"huds_4b_5c",
				"ca_commercial_use",
				"ca_units_sq_ft_total",
				"ca_units_sq_ft_non",
				"ca_units_sq_ft_res",
				"huds_4d_1",
				"huds_4d_2",
				"ca_ins_prop_replacementYN",
				"ca_ins_flood_reqd",
				"ca_ins_flood_100_pct",
				"ca_ins_flood_NFIP_max",
				"ca_ins_flood_coverage_GSE",
				"ca_ins_flood_amount_GSE",
				"ca_lit_suits_filed"
			);
			foreach ($a as $fld) {
				$data[$fld] = '';
			}
		} // end of Section4 is 'N'
	} // end of HUD 9991 (115)
	
	// Special for HUD 9992 (114)
	if ($lend == 114) {
		if ($data['ca_const_completed_all'] != 'Yes') {
			$data['hudc_3c_7'] = number_format($data['ca_units_planned'],0);
			$data['hudc_3c_8'] = number_format($data['ca_units_completed'],0);
		}
		if ($data['hudc_3d_1-2'] == 'Existing') {
			$data['hudc_3d_1'] = number_format($data['ca_units_planned'],0);
			$data['hudc_3d_1a'] = number_format($data['ca_units_owner'],0);
			$data['hudc_3d_1b'] = number_format($data['ca_units_investor'],0);
		} else {
			$data['hudc_3d_2'] = number_format($data['ca_units_planned'],0);
			$data['hudc_3d_2a'] = number_format($data['ca_units_owner'],0);
			$data['hudc_3d_2b'] = number_format($data['ca_units_investor'],0);
		}
	}
	
	// Special for HUD 9991 (115) & HUD 9992 (114)
	// Creates lender_city, state and zip.
	if ($lend == 114 || $lend == 115) {
		if (isset($data['GSE_lender_csz'])) {
			$csz = str_replace('  ', ' ', $data['GSE_lender_csz']);
			if (strlen($csz) == 0) {
				trigger_error("HUD Form - No data in GSE_lender_csz.");
			} else {
				$cszary = explode(" ", $csz);
				$elements = count($cszary);
				if ($elements == 1) {
					$data['GSE_lender_city'] = $csz;
					trigger_error("HUD Form - Only 1 element in csz.");
				} elseif ($elements == 2) {
					if (strlen($cszary[1]) == 2) {
						$data['GSE_lender_city'] = $cszary[0];
						$data['GSE_lender_state'] = $cszary[1];
						trigger_error("HUD Form - Zip missing from csz.");
					} else {
						$data['GSE_lender_city'] = $csz;
						trigger_error("HUD Form - 2 elements in csz, but no state found.");
					}
				} else {
					// 3 or more elements
					$zip = $cszary[$elements - 1];
					$state = $cszary[$elements - 2];
					$city = '';
					for ($x = 0; $x < $elements - 2; $x++) {
						$city = ' ' . $cszary[$x];
					}
					$city = trim($city);
					while (stripos($city, ",") !==false) {
						$city = str_replace(",", "", $city);
					}
					
					if (strlen($zip) == 5 || strlen($zip) == 10) { 
						$data['GSE_lender_zip'] = $cszary[$elements - 1];
						if (strlen($state) == 2) {
							$data['GSE_lender_state'] = $cszary[$elements - 2];
							$data['GSE_lender_city'] = $city;
						} else {
							trigger_error("HUD Form - No lender state.");
							$data['GES_lender_city'] = $city . ' ' . $state;
						}
					} elseif (strlen($zip) == 2) {
						// state is in zip field
						$data['GES_lender_state'] = $zip;	
						$data['GES_lender_city'] = $city . ' ' . $state;
						trigger_error("HUD Form - No lender zip.");
					} else {
						// last field is neither state nor zip
						trigger_error("HUD Form - No lender state or zip.");
						$data['GSE_lender_city'] = $csz;
					}
				} // end of 3 or more elements.
			} // end of csz > ''
		} else {
			trigger_error("HUD Form - Missing GSE_lender_csz.");
		}
	} // end of HUD 9991 (115) & HUD 9992 (114)
	
	// Special for KeyBank (165) - Builds text for Special Assessments.
	if ($lend == 165) {
		$txt = '';
		if ($data['ca_fin_special_now'] == 'Yes') {
			$amts = PaymentText($data['ca_fin_special_low'], $data['ca_fin_special_high'],
				 $data['ca_fin_special_int']);
			$txt = "Current - Reason: " . $data['ca_fin_special_reason'] . '  '
				. $amts;
			if (isset($data['kc_G_4a1']) && strlen($data['kc_G_4a1']) > 0) 
				$txt .= "  Final Due Date is " . $data['kc_G_4a1'];
		}
		if ($data['ca_fin_special_planned'] == 'Yes') {
			if (strlen($txt) > 0) $txt .= chr(13) . chr(10);
			$txt .= "Pending - Reason: " . $data['ca_fin_special_planned_text'];
			if (isset($data['kc_G_4a2']) && strlen($data['kc_G_4a2']) > 0) 
				$txt .= "  Payment Amounts: " . $data['kc_G_4a2'];
			if (isset($data['kc_G_4a3']) && strlen($data['kc_G_4a3']) > 0) 
				$txt .= "  Final Due Date: " . $data['kc_G_4a3'];
		}
		
		if (strlen($txt) > 0) {
			$data['kc_G_4a_prog'] = $txt;
			$fmts['kc_G_4a_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 90, 
				'fmt_lines' 	=> 5, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question G-4',
				'fmt_text'		=> 'Special Assessments'
			);
		}
	} // end of KeyBank (165)
	
	// Special for Loan Depot (169)
	if ($lend == 169) {
		$notes = '';
		
		$u = $data['ca_utilities_included'];
		if ($u == '(None)') {
			$data['ldq_fin_3_prog'] = 'No';
		} else {
			$data['ldq_fin_3_prog'] = 'Yes';
			$data['ldq_fin_3_msg_prog'] = "(See below.)";
			$notes = "Utilities Included: " . $data['ca_utilities_included'];
		}
		
		if ($data['ca_loan_deed_or_resale'] == "Yes") {
			if (strlen($notes) > 0) $notes .= chr(13) . chr(10);
			$notes .= "Deed or Resale Restrictions: " . $data['ca_loan_deed_or_resale_text'];
		}
				
		$sa = $data['ca_fin_special_now_or_planned'];
		if ($sa == 'Yes') {
			if ($data['ca_fin_special_now'] == 'Yes') {
				$txt = PaymentText($data['ca_fin_special_low'], 
					$data['ca_fin_special_high'], $data['ca_fin_special_int']);
				if (strlen($notes) > 30) $notes .= chr(13) . chr(10);
				$notes .= "Special Assessment Terms: " . $txt;
				$data['ldq_sa_terms_prog'] = '(See below.)';
			} else {
				$data['ldq_sa_terms_prog'] = "(Not yet determined.)";
			}
		}
		if (strlen($notes) > 0) {
			$data['ldq_notes_prog'] = $notes;
			$fmts['ldq_notes_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 80, 
				'fmt_lines' 	=> 5, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Notes/Explanation',
				'fmt_text'		=> ''
			);
		}
			
		// all of the fields are loaded. If not phased, p and a fields are blanked.
		if (!isset($data['ldq_uo_t4'])) $data['ldq_uo_t4'] = 0;
		if (!isset($data['ldq_uo_p4'])) $data['ldq_uo_p4'] = 0;
		if (!isset($data['subject_phase_owner'])) $data['subject_phase_owner'] = 0;
		if (!isset($data['subject_phase_investor'])) $data['subject_phase_investor'] = 0;
		if (!isset($data['subject_phase_declarant'])) $data['subject_phase_declarant'] = 0;
		if (!isset($data['subject_phase_assn_owned'])) $data['subject_phase_owned'] = 0;
		$txt = '';
		$val = $data['ca_const_phasing_type'];
		$dev = $data['ca_units_declarant'];
		$aff = $data['ca_units_affordable'];
		$ctl = $data['ca_units_stabilized'];
		
		if ($dev == 0) {
			// there are no developer-owned units.
			$data['ldq_uo_t3_prog'] = 0;
			$data['ldq_uo_p3_prog'] = 0;
			$data['ldq_uo_a3_prog'] = 0;
			$data['ldq_uo_t4_prog'] = 0;
			$data['ldq_uo_p4'] 		= 0;
			$data['ldq_uo_a4_prog'] = 0;
			
		} elseif ($aff == 0 && $ctl == 0) {
			// there are no restricted units, but some dev owned could be in phase.
			$data['ldq_uo_t3_prog'] = $dev;
			$data['ldq_uo_t4_prog'] = 0;
			$data['ldq_uo_p4'] = 0;
			$data['ldq_uo_a4_prog'] = 0;
			$data['ldq_uo_p3'] = $data['subject_phase_declarant'];
			if (!is_numeric($data['subject_phase_declarant'])) {
				$data['ldq_uo_a3_prog'] = "(ukn)";	
			} else {
				$x = $dev - $data['subject_phase_declarant'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_a3_prog'] = $x;
			}
			
		} else {
			// there are developer-owned and restricted units
			if (!is_numeric($data['ldq_uo_t4']) || !is_numeric($data['ldq_uo_p4'])) {
				// we can't compute values.
				$data['ldq_uo_t3_prog'] = $dev;
				$data['ldq_uo_p3_prog'] = $data['subject_phase_declarant'];
				if (!is_numeric($data['subject_phase_declarant'])) {
					$x = '(ukn)';
				} else {
					$x = $dev - $data['subject_phase_declarant'];
				}
				$data['ldq_uo_a3_prog'] = $x;
				
				$data['ldq_uo_t4_prog'] = '(ukn)';
				$data['ldq_uo_p3'] 		= '(ukn)';
				$data['ldq_uo_a3_prog'] = '(ukn)';
				$data['ldq_uo_s3_prog'] = '*';
				$data['ldq_uo_text_prog'] = "The number of developer-owned units that are "
					. "restricted is unknown." . chr(13) . chr(10) . "Value(s) shown are the "
					. "total developer-owned units.";
			} else {
				$x = $dev - $data['ldq_uo_t4'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_t3_prog'] = $x;
				
				$x = $data['ldq_uo_t4'] - $data['ldq_uo_p4'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_a4'] = $x;
			
			}
		}
		if ($val != 'Y') {
			// blank the subject phase and All previous phases fields.
			$data['subject_phase_owner'] = '';
			$data['ldq_uo_a1_prog'] = '';
			$data['subject_phase_investor'] = '';
			$data['ldq_uo_a2_prog'] = '';
			$data['ldq_uo_p3_prog'] = '';
			$data['ldq_uo_a3_prog'] = '';
			$data['ldq_uo_s3_prog'] = '';
			$data['ldq_uo_p4']		= '';
			$data['ldq_uo_a4_prog'] = '';
			$data['subject_phase_assn_owned'] = '';
			$data['ldq_uo_5a_prog'] = '';
			if ($val == 'N') $txt = "This association is not subject to phasing.";
			else $txt = "Contact developer for this information.";
			
		} else {
			// Phased
			if (!is_numeric($data['subject_phase_owner'])) {
				$data['ldq_uo_a1_prog'] = $data['subject_phase_owner'];
			} else {
				$x = $data['ca_units_owner'] - $data['subject_phase_owner'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_a1_prog'] = $x;
			}
			if (!is_numeric($data['subject_phase_investor'])) {
				$data['ldq_uo_a2_prog'] = $data['subject_phase_investor'];
			} else {
				$x = $data['ca_units_investor'] - $data['subject_phase_investor'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_a2_prog'] = $x;
			}
			if (!is_numeric($data['subject_phase_assn_owned'])) {
				$data['ldq_uo_a5_prog'] = $data['subject_phase_assn_owned'];
			} else {
				$x = $data['ca_units_assn_owned'] - $data['subject_phase_assn_owned'];
				if ($x < 0) $x = 0;
				$data['ldq_uo_a5_prog'] = $x;
			}			
		} // end of phased
		
		$data['ldq_uo_text_prog'] = $txt;
		$fmts['ldq_uo_text_prog'] = array(
			'fmt_type'		=> 2,
			'fmt_width' 	=> 90, 
			'fmt_lines' 	=> 2, 
			'fmt_blanked' 	=> '',
			'fmt_blanked_field'	=> '', 
			'fmt_forced'	=> '',
			'fmt_title'		=> 'Unit Ownership',
			'fmt_text'		=> 'Developer-owned units'
		);
	} // end of Loan Depot (169)
	
	// Special for Morgan Stanley (86)
	if ($lend == 86) {
		if ($data['ca_addl_assn'] == 'Yes') {
			if ($data['ca_relationship'] == 'S') $txt = "In addition to the Master Association, m";
			else $txt = "M";
			$txt .= "embers of this association are required to be a member of "
				. $data['ca_addl_assn_name'];
			$data['mor_24_prog'] = $txt;
			$fmts['mor_24_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 10, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question 24',
				'fmt_text'		=> 'Additional Associations'
			);
		}		
	} // end of Morgan Stanley (86)
	
	// Special for Movement Mortgage Conventional (19)
	if ($lend == 19) {
		/*
			Addendum B should only be completed for new projects, defined as:
			1. having units not yet completed and/or
			2. less than 90% of units conveyed and/or
			3. not yet turned over to owners.
			All fields on that page begin with mm_B_. Regular fields are copied
			  to the mm_B_ fields if any of the above conditions apply.
			Phasing fields are only copied if that applies.
		*/
		if ($data['ca_type'] == "L") $data['mm_1_LMA_prog'] = "(LMA)";
			
		
		// Q II-4
		if ($data['ca_loan_ineligible1'] == 'Yes'
		 || $data['ca_loan_ineligible3'] == 'Yes'
		 || $data['ca_loan_ineligible4'] == 'Yes'
		 || $data['ca_loan_ineligible6'] == 'Yes'
		 || $data['ca_loan_ineligible7'] == 'Yes') {
			$data['mm_II_4_prog'] = 'Yes';
		} else {
			$data['mm_II_4_prog'] = 'No';
		}
				
		// Q II-5
		if ($data['hotel_registration'] == 'Yes'
		 || $data['hotel_maid'] == 'Yes'
		 || $data['hotel_shortterm'] == 'Yes'
		 || $data['ca_rules_changes_int'] == 'Yes') {
			$data['mm_II_5_prog'] = 'Yes';
		} else {
			$data['mm_II_5_prog'] = 'No';
		}
		
		// Q II-6
		if ($data['hotel_shortterm'] == 'Yes'
		 || $data['ca_rental_pool'] == 'Yes') {
			$data['mm_II_6_prog'] = 'Yes';
		} else {
			$data['mm_II_6_prog'] = 'No';
		}
		
		// Q II_21 & 21a
		if ($data['ca_facilities_ownership'] == "(n/a)") {
			$data['mm_II_21_msg_prog'] = "(No amenities/facilities.)";
			$data['ca_facilities_required'] = '';
			
		} elseif ($data['ca_facilities_ownership_dev_any'] == 'Yes'
		 || $data['ca_facilities_ownership_other_any'] == 'Yes') {
			$data['mm_II_21_prog'] = 'No';
			$data['mm_II_21_text_prog'] = $data['ca_facilities_ownership'];
			$fmts['mm_II_21_text_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 30, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> "",
				'fmt_title'		=> "Common Areas Ownership",
				'fmt_text'		=> "Common Areas are owned by: " 
			);
			
		} else {
			$data['mm_II_21_prog'] = 'Yes';
			$data['ca_facilities_required'] = '';
		}
		
		// Addendum A
		if ($data['ca_const_type'] == 'C') {
			if (!isset($data['mm_A_I_Date'])) $data['mm_A_I_Date'] = '';
			if ($data['ca_const_substantial_rehab'] == 'Yes') {
				$data['mm_A_I_2_prog'] = 'Yes';
				$data['mm_A_I_3_prog'] = 'No';
				$data['mm_A_I_2a_prog'] = $data['mm_A_I_Date'];
			} else {
				$data['mm_A_I_2_prog'] = 'No';
				$data['mm_A_I_3_prog'] = 'Yes';
				$data['mm_A_I_3a_prog'] = $data['mm_A_I_Date'];
			}
		} else {
			$data['mm_A_I_2_prog'] = 'No';
			$data['mm_A_I_3_prog'] = 'No';
		}
		
		// Addendum B - New Construction only
		// Note that the "subject phase" fields are used both in Part I and in Addendum B.
		// For this reason, the fields in Addendum B have different names because they are
		//  loaded if new construction.
		 
		$phased = $data['ca_const_phasing_type'];
		if (IsNewConstruction()) {
			// This is "new construction". Addendum B is needed.
			// This holds fields for all projects meeting above criteria:
			$ary_mm1 = array(
				"ca_name", 
				"ord_buyer_name", 
				"ord_escrow_num", 
				"ca_units_planned",
				"ca_units_completed",
				"ca_const_first_sale",
				"ca_units_conveyed",
				"subject_phase_contract_project",
				"ca_units_investor",
				"ca_units_owner_occupied",
				"subject_phase_sales_90_project",
				"ca_const_phasing_num",
				"ca_units_declarant",
				"signature_name",
				"signature_title",
				"ReportDate"
			);
			$fmts['mm_B_ca_name'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);
			$fmts['mm_B_ord_buyer_name'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> ""
			);

			// This is loaded only if still subject to phasing.
			if ($phased == 'Y') {
				$ary_mm2 = array(
					"subject_phase_planned",
					"subject_phase_completed",
					"subject_phase_conveyed",
					"subject_phase_contract",
					"subject_phase_investor",
					"subject_phase_owner",
					"subject_phase_sales_90",
					"ca_const_phasing_num",
					"ord_home_phase",
					"subject_phase_declarant",
					"subject_phase_facilities_completeYN"
				);
				$ary_mm1 = array_merge($ary_mm1, $ary_mm2);
				if ($data['subject_phase_planned'] == $data['subject_phase_completed']) {
					$data['mm_B_9_prog'] = 'Yes';
				} else {
					$data['mm_B_9_prog'] = 'No';
				}
			} elseif ($phased == 'N') {
				$data['mm_B_no_phasing'] = "This project is not phased.";
				$data['mm_B_9_msg'] = "(n/a)";
				$data['mm_B_10_msg'] = "(n/a)";
			} elseif ($phased == 'C') {
				$data['mm_B_no_phasing'] = "Contact developer for all phase information.";
			}
			
			if ($data['ca_units_planned'] == $data['ca_units_conveyed']) {
				$data['mm_B_8'] = '';
				$data['mm_B_8a'] = '';
				$data['mm_B_8_msg'] = '(n/a)';
				$data['mm_B_8a_msg'] = '(n/a)';
			}
			foreach($ary_mm1 as $val) {
				$data['mm_B_' . $val] = $data[$val];
			}
			
		} else {
			// not new construction
			// None of these fields are loaded.
		} // end of conditions apply
		
		// Addendum C
		if ($data['ca_fin_special_now_or_planned'] == 'Yes') {
			$data['mm_C_ca_name_prog'] = $data['ca_name'];
			$fmts['mm_C_ca_name_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> "--",
				'fmt_blanked_field'	=> "", 
				'fmt_forced'	=> "",
				'fmt_title'		=> "",
				'fmt_text'		=> "" 
			);
			$data['mm_C_signature_name_prog'] = $data['signature_name'];
			$data['mm_C_signature_title_prog'] = $data['signature_title'];
			$data['mm_C_ReportDate_prog'] = $data['ReportDate'];
		}		 
	} // end of Movement Mortgage (19)
	
	// Special for NewRes (156)
	if ($lend == 156) {
	
		// Q1
		if ($data['ca_type'] == "C" || $data['ca_type'] == "P") $data['nrc_1_prog'] = "Yes";
		else $data['nrc_1_prog'] = "No";
		
		// Q5
		$tst = $data['ca_units_declarant'] + $data['ca_units_declarant_rented'];
		$data['nrc_5_prog'] = $tst;
		if ($tst == 0) {
			$data['nrc_5a_prog'] = '(n/a)';
			$data['nrc_5b_prog'] = '(n/a)';
		} else {
			$data['nrc_5a_prog'] = $data['ca_units_declarant_rented'];
			$data['nrc_5b_prog'] = $data['ca_units_declarant'];
		}
			
		// Q15a
		if ($data['ca_loan_ineligible2'] == 'Yes' || $data['ca_rental_pool'] == 'Yes'
		 || $data['ca_loan_restricted_occupancy'] == 'Yes') {
			$data['nrc_15a_prog'] = 'Yes';
		} else {
			$data['nrc_15a_prog'] = 'No';
		}
		// Q15b
		if ($data['ca_loan_ineligible1'] == 'Yes' || $data['ca_loan_restricted_occupancy'] == 'Yes'
		 || $data['ca_loan_ineligible3'] == 'Yes') {
			$data['nrc_15b_prog'] = 'Yes';
			$txt = '';
			if ($data['ca_loan_ineligible1'] == 'Yes') 			$txt = "Timeshare, ";
			if ($data['ca_loan_ineligible3'] == 'Yes')			$txt .= "Common-interest ownership, ";
			if ($data['ca_loan_restricted_occupancy'] == "Yes") $txt .= "Occupancy restrictions";
			$data['nrc_15b_text_prog'] = trim($txt, ", ");
			$fmts['nrc_15b_text_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 51, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question 15b',
				'fmt_text'		=> 'Explanation:'
			);
		} else {
			$data['nrc_15b_prog'] = 'No';
		}
		
		// Q22
		if ($data['ca_commercial_use'] == 'No') $data['nrc_22_msg_prog'] = "(n/a)";
		
		// Q26
		$tst = 'No';
		if ($data['ca_fin_separate_accts'] == 'Yes' && $data['ca_fin_bank_stmts'] == 'Yes')
			$tst = 'Yes';
		if ($data['cam_separate_accounts'] == 'Yes' && $data['ca_fin_reserves_transfers'] == 'Yes')
			$tst = 'Yes';
		if ($data['ca_fin_reserves_2_sigs'] == 'Yes') $tst = 'Yes';
		$data['nrc_26_prog'] = $tst;
		
	} // end of NewRes (156)
	
	// Special for Plaza FHA (57)
	// Owner occupancy is calculated to ignore REO units.
	if ($lend == 57) {
		if ($data['ca_const_phasing_type'] == 'C') {
			$data['plf_4_text'] = "(Contact" . chr(10) . "Developer)";
		} else {
			$data['plf_4_text'] = "";
			if (is_null($data['ca_units_conveyed'])) 	$data['ca_units_conveyed'] = 0;
			if (is_null($data['ca_units_owner'])) 		$data['ca_units_owner'] = 0;
			if (is_null($data['ca_units_reo'])) 		$data['ca_units_reo'] = 0;
			
			if (!array_key_exists('plf_phase_conveyed', $data) || !$data['plf_phase_conveyed'] > '')
					$data['plf_phase_conveyed'] = 0;
			if (!array_key_exists('plf_phase_owner', $data) || !$data['plf_phase_owner'] > '')
					$data['plf_phase_owner'] = 0;

			if ($data['ca_const_phasing_type'] != 'Y') {
				$conveyed = $data['ca_units_conveyed'];
				$owner = $data['ca_units_owner'];
			} else {
				$conveyed = $data['plf_phase_conveyed'];
				$owner = $data['plf_phase_owner'];
			} 
			
			$conveyed = $conveyed - $data['ca_units_reo'];
			$owner = $owner - $data['ca_units_reo'];
			if ($conveyed < 1) {
				$data['plf_4_text'] = "(None" . chr(10) . "Conveyed)";
			} else {
				if ($owner/$conveyed < 0.5) $data['plf_4'] = 'No';
				else $data['plf_4'] = 'Yes';
			}
		} // end of 50% calculation
		
		if ($data['ca_ins_reporting'] == 'I') {
			$data['plf_7'] = 'Yes';
			
			$dte = strtotime($data['plf_7b_date']);
			if ($dte > time()) $data['plf_7b'] = 'Yes';
			else $data['plf_7b'] = 'No';
			$data['plf_7b_date'] = date('m-d-Y', $dte);
			
			if ($data['plf_7a'] != 'Yes') $data['plf_7'] = 'No';
			if ($data['plf_7b'] != 'Yes') $data['plf_7'] = 'No';
			if ($data['plf_7c'] != 'Yes') $data['plf_7'] = 'No';
			if ($data['plf_7d'] != 'Yes') $data['plf_7'] = 'No';
				
			if ($data['ca_ins_flood_reqd'] != 'No' && $data['plf_7e'] == 'No')  
				$data['plf_7'] = 'No';
			
		} else {
			$data['plf_7'] = '';
			$data['plf_7a'] = '';
			$data['plf_7b'] = '';
			$data['plf_7b_date'] = '';
			$data['plf_7c'] = '';
			$data['plf_7d'] = '';
			$data['plf_7e'] = '';
			$data['plf_7e_text'] = '';
			$data['plf_8'] = '';
		} // end of insurance
	} // end of Plaza FHA
	
	// Special for PNC (70 & 72)
	if ($lend == 70 || $lend == 72) {
		//Q3
		if ($data['ca_facilities_complete'] == 'Yes') {
			$data['ord_home_phase'] = '';
			$data['ca_facilities_incomplete_note'] = '';
			$data['pnc_3b3'] = '';
		} else {
			if ($data['ord_home_phase'] == '(n/a)') $data['ord_home_phase'] = '(none)';
			$txt = $data['ca_const_finished_future'];
			if ($txt == "(Contact developer.)") $txt = "Contact developer.";
			$data['pnc_3b3'] = $data['pnc_3b3'] . "%";
			$data['pnc_3b4_prog'] = $txt;
		}
		//Q5
		$list = $data['ca_facilities_list'];
		if ($list == "(None)") {
			$data['pnc_5a_prog'] = "No";
			$data['pnc_5b_prog'] = "No";
			$data['pnc_5c_prog'] = "No";
			$data['pnc_5d_prog'] = "No";
			$data['pnc_5e_prog'] = '(None)';
		
		} else {
			if (stripos($list, "swim") !== false) {
				$data['pnc_5a_prog'] = "Yes";
				$list = str_ireplace("Swimming Pool", "", $list);
			} else {
				$data['pnc_5a_prog'] = "No";
			}
			if (stripos($list, "club house") !== false)	{
				$data['pnc_5b_prog'] = "Yes";
				$list = str_ireplace("Club House", "", $list);
			} else {
				$data['pnc_5b_prog'] = "No";
			}
			if (stripos($list, "greenbelt") !== false)	{
				$data['pnc_5c_prog'] = "Yes";
				$list = str_ireplace("Greenbelt", "", $list);
			} else {
				$data['pnc_5c_prog'] = "No";
			}			
			$list = str_replace(", ,", ", ", $list);
			$list = trim($list, ",");
			$list = trim($list);
			
			if (strlen($list) > 0) {
				$data['pnc_5d_prog'] = "Yes";
				$data['pnc_5e_prog'] = $list;
				$fmts['pnc_5e_prog'] = array(
					'fmt_width' 	=> 80, 
					'fmt_lines' 	=> 4, 
					'fmt_blanked' 	=> '(n/a)', 
					'fmt_blanked_field' => '',
					'fmt_forced'	=> ''
				);
			} else {
				$data['pnc_5d_prog'] = "No";
				$data['pnc_5e_prog'] = '';
			}
		} // end of not None
		
		//Q10
		if ($data['ca_specific_uses'] == "R") {
			$data['ca_non_residential_uses'] = '';
			$data['ca_fin_non_incidental_amt'] = '';
			$data['ca_units_planned_non'] = '';
			$data['ca_units_pct_non_residential'] = '';
		}
		
		//Q11 - This one has a lot of questions.
		// b
		if ($data['ca_land_use_inclusionary'] == "Yes" || $data['ca_units_affordable'] > 0) 
			$data['pnc_11b_prog'] = "Yes";
		// h
		if ($data['ca_loan_ineligible1'] == "Yes" || $data['ca_loan_ineligible2'] == "Yes"
				|| $data['ca_rental_pool'] == "Yes"
				|| stripos($data['ca_loan_hotel_services'], "Interior Adjoining Doors") !== false)
			$data['pnc_llh_prog'] = "Yes";
		// i
		if ($data['ca_loan_hotel_services'] == "(None)") {
			$data['pnc_11i_prog'] = "No";
			$data['ca_loan_hotel_services'] = '';
		} else {
			$data['pnc_11i_prog'] = "Yes";
		}
		// k
		if ($data['ca_units_stabilized'] > 0) $data['pnc_11k_prog'] = "Yes";
		else $data['ca_units_stabilized'] = '';
		
		// Q19 - Foreclosures
		if ($data['ca_loan_foreclosure'] == "No") {
			// first box will be checked.
		} else {
			$tst = $data['ca_loan_foreclosure_months3'];
			// Blank, 1-6, 7-12, >12
			$note = $data['ca_loan_foreclosure_notes'];
			$mons = $data['ca_loan_foreclosure_months'];
			// Blank, None, 1, 2, 3, 4, 5, 6, 9, 12, Unlimited, (See statutes.), (See note.)
			
			if ($tst == "1-6" || $tst == "7-12") {
				// the proper box will already be checked.
			} else {
				$data['pnc_19d_prog'] = "Yes";
			}
				
			if (strlen($note) == 0 || $note == "(n/a)") {
				if ($mons == "(See statutes.)") {
					$data['pnc_19e_prog'] = "(See statutes.)";
				} elseif (strlen($mons) == 0 || $mons == "None" || $mons == "(See note.)") {
					$data['pnc_19e_prog'] = "(Unknown)";
				} elseif ($mons == "Unlimited") {
					$data['pnc_19e_prog'] = "Unlimited";
				} elseif ($tst == ">12") {
					$data['pnc_19e_prog'] = "More than 12 months.";
				} else {
					$data['pnc_19e_prog'] = "";
				}
			} else {
				$data['pnc_19e_prog'] = $note;
			} // end of note logic
			
			// add format for notes	
			$fmts['pnc_19e_prog'] = array(
				'fmt_width' 	=> 80, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '(n/a)', 
				'fmt_blanked_field' => '',
				'fmt_forced'	=> ''
			);
		} // end of ca_loan_foreclosure != No
	} // end of PNC (70)
	
	// Special for Prime Lending (47)
	if ($lend == 47) {
		if ($data['ca_const_completed_all'] == 'Yes') {
			$data['ca_const_phasing_type'] = '';
			$data['pl_1b'] = '';
			$data['ca_const_phasing_compltd'] = '';
			$data['ca_const_phasing_num'] = '';
			$data['pl_1e_prog'] = '';
			$data['ca_facilities_complete'] = '';
		} else {
			$data['pl_1e_prog'] = $data['ca_units_planned'];
		}
		if ($data['ca_const_converted_3_notblank'] == 'No') {
			$data['ca_const_repairs_complete'] = '';
		}
	}
	
	// Special for Rocket Mortgage (161)
	if ($lend == 161) {
		// Q 1
		$typ = $data['ca_type'];
		$txt = '';
		if ($typ == 'O') $txt = 'Co-op';
		elseif ($typ == 'L') $txt = 'LMA';
		$data['roc_1_prog'] = $txt;
		
		// Q 7
		if ($data['ca_const_phasing_type'] == 'Y') {
			// no message
		} else {
			$data['roc_7_text_prog'] = $data['ca_const_phasing_msg'];
			$fmts['roc_7_text_prog'] = array(
				'fmt_width' 	=> 100, 
				'fmt_lines' 	=> 3, 
				'fmt_blanked' 	=> '--', 
				'fmt_blanked_field' => '',
				'fmt_forced'	=> '',
				'fmt_title'		=> '',
				'fmt_text'		=> ''
			);
		}
		if ($data['ca_const_phasing_type'] == 'Y') {
			$data['roc_7_phase_na'] = "(n/a)";
		} else {
			foreach($data as $i => $v) {
				if (substr($i, 0, 14) == "subject_phase_") {
					$data[$i] = '';
				}
			}
		}
		
		// Q 9
		$txt = '';
		$data['roc_9_prog'] = 'No';
		$data['roc_9a_prog'] = 'No';
		if ($typ == 'O') {
			$txt = 'Co-op';
		} elseif ($typ == 'L') {
			$txt = 'Landscape Maintenance Association';
		} elseif ($typ == 'P') {
			if ($data['ca_relationship'] == 'M') $txt = "Master Association";
			else $txt = 'PUD';
		} elseif ($data['ca_units_planned_res'] == 0) {
			$txt = 'Commercial Condo';
		} elseif ($data['ca_units_planned_non'] > 0) {
			$txt = 'Has non-residential units';
		}
		if (strlen($txt) > 0) {
			$data['roc_9a_prog'] = 'Yes';
			$data['roc_9b_prog'] = $txt;
		}
		if ($data['ca_loan_ineligible1'] == 'Yes'
		 || $data['ca_loan_ineligible2'] == 'Yes'
		 || $data['ca_loan_ineligible6'] == 'Yes'
		 || $data['ca_loan_ineligible7'] == 'Yes'
		 || $data['roc_9a_prog'] == 'Yes') {
			$data['roc_9_prog'] = 'Yes';
		}	
		
		// Q 10
		$txt = $data['ca_non_real_estate_amenities'];
		if (strlen($txt) > 0) {
			if (stripos($txt,'boat') !== false) {
				$data['roc_10a_prog'] = 'Yes';
				$txt = str_replace('Boat Slips/Docks', '', $txt);
			}
			if (stripos($txt,'cabana') !== false) {
				$data['roc_10b_prog'] = 'Yes';
				$txt = str_replace('Cabanas', '', $txt);
			}
			$txt = str_replace(", , ", ", ", $txt);
			$txt = trim($txt);
			$txt = trim($txt, ",");
			$txt = trim($txt);
			if (strlen($txt) > 0) {
				$data['roc_10c_prog'] = 'Yes';
				$data['roc_10d_prog'] = $txt;
			}
		}
			
		// Q 13		N/A is checked if none apply
		if (!isset($data['roc_13d'])) $data['roc_13d'] = 'No';
		if (!isset($data['roc_13i'])) $data['roc_13i'] = 'No';
		if ($data['ca_loan_ineligible2'] == 'Yes'
		 || $data['hotel_shortterm'] == 'Yes'
		 || $data['hotel_registration'] == 'Yes'
		 || $data['ca_rental_pool'] == 'Yes'
		 || $data['ca_rental_pool_mandatory'] == 'Yes'
		 || $data['hotel_maid'] == 'Yes'
		 || $data['roc_13d'] == 'Yes'
		 || $data['roc_13i'] == 'Yes') {
			$data['roc_13_prog'] = 'No';
		} else {
			$data['roc_13_prog'] = 'Yes';
		}
		
		// Q 15
		if ($data['ca_units_max_owned'] == "(ukn)") {
			$data['roc_15'] = '';
			$data['roc_15_prog'] = "(Unknown)";
		}
		
		// Q 23		
		if ($data['ca_lit_foreclosure'] == "(Unknown)") {
			$data['roc_23_msg_prog'] = "(Unknown)";
			$data['roc_23_prog'] = $data['ca_lit_suits_filed'];
		} else {
			$data['roc_23_prog'] = $data['ca_lit_any_foreclosure'];
		}
		
		// Q 24
		$txt = '';
		if ($data['ca_rules_application'] == 'Yes') $txt  = "Application req'd.";
		if ($data['ca_rental_prohibited'] == 'Yes') {
			$txt .= ' Renting prohibited.';
		} elseif ($data['ca_rental_limited_num'] == 'Yes' || $data['ca_rental_limited_owner'] == 'Yes') {
			$txt .= ' Limited rentals.';
		}
		$txt = trim($txt); 
		if (strlen($txt) > 0) {
			$data['roc_24g_prog'] = 'Yes';
			$data['roc_24g_text_prog'] = trim($txt);
			$fmts['roc_24g_text_prog'] = array(
				'fmt_width' 	=> 20, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '--', 
				'fmt_blanked_field' => '',
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Questions 24 & 25',
				'fmt_text'		=> 'Restrictions in project legal documents.'
			);
		} else {
			$data['roc_24g_prog'] = 'No';
		}
		
		if (!isset($data['roc_24b'])) $data['roc_24b'] = 'No';
		if (!isset($data['roc_24d'])) $data['roc_24d'] = 'No';
		if (!isset($data['roc_24f'])) $data['roc_24f'] = 'No';
		if ($data['ca_age_restricted'] == 'No'
		 && $data['roc_24b'] == 'No'
		 && $data['ca_loan_restricted_occupancy'] == 'No'
		 && $data['roc_24d'] == 'No'
		 && $data['ca_rules_refusal'] == 'No'
		 && $data['roc_24f'] == 'No'
		 && $data['roc_24g_prog'] == 'No') {
			$data['roc_24h_prog'] = 'N/A';
		} else {
			$data['roc_24h_prog'] = '';
		}
		
		// Q 25
		if ($data['roc_24h_prog'] == 'N/A') {
			$data['roc_25_text_prog'] = "(n/a)";
		} elseif ($data['roc_24b'] == 'Yes'
		 || $data['roc_24d'] == 'Yes'
		 || $data['ca_rules_refusal'] == 'Yes'
		 || $data['roc_24f'] == 'Yes'
		 ||	$data['roc_24g_prog'] == 'Yes') {
			$data['roc_25_prog'] = "Yes";
		} elseif ($data['ca_loan_restricted_occupancy'] == 'Yes') {
			$data['roc_25_text_prog'] = "(No representation.)";
		}
		
		// Q27
		$t = $data['ca_asmt_range'];
		if ($data['ca_asmt_reg_int'] == "Monthly") {
			$data['roc_27_prog'] = $t;
		} else {
			$data['roc_27_prog'] = 
				PaymentText($data['ca_asmt_reg_low'], $data['ca_asmt_reg_high'], $data['ca_asmt_reg_int']);
		}
		$fmts['roc_27_prog'] = array(
			'fmt_type'		=> 2,
			'fmt_width' 	=> 20, 
			'fmt_lines' 	=> 1, 
			'fmt_blanked' 	=> '--', 
			'fmt_blanked_field' => '',
			'fmt_forced'	=> '',
			'fmt_title'		=> 'Question 27',
			'fmt_text'		=> 'What is the amount each unit is charged for HOA dues per month?'
		);
		
		// Q 29
		if ($data['ca_fin_delinq_60_over_15_pct'] == 'Yes') $data['roc_29d_prog'] = "(Not tracked.)";
		
		// Q 30b
		if ($data['ca_fin_separate_accts'] == 'Yes' && $data['ca_fin_separate_accts'] == 'Yes')
			$data['roc_30b_prog'] = 'Yes';
	} // end of Rocket Mortgage (161)
	
	// Special STARS (26), (28), (59)
	// THESE 3 HAVE BEEN DISABLED. ONLY (102) IS ACTIVE AS OF 08-09-19
	if ($lend == 26) {
		die("STARS 26 has been disabled.  Use STARS 102, instead.");
	}
	if ($lend == 28) {
		die("STARS 28 has been disabled.  Use STARS 102, instead.");
	}
	if ($lend == 59) {
		die("STARS 59 has been disabled.  Use STARS 102, instead.");
	}
/*
		// Needed because field is used twice on form.
		$data['mspro_2c'] = $data['ca_loan_ineligible6'];
		
		if ($data['ca_loan_foreclosure_months2'] == "0-6") {
			$data['ca_loan_foreclosure_months'] = '';
			$data['ca_loan_foreclosure_notes'] = '';
		}
		$tst = trim('' . $data['ca_units_pct_non_residential'], "%");
		$dcml = strpos($tst, ".");
		if ($dcml !== false) {
			$tst = substr($tst, 0, $dcml);
		}
		$val = intval($tst);
		if ($val > 20) {
			$data['mspro_29'] = "Yes";
			$data['mspro_29a'] = trim('' . $data['ca_units_pct_non_residential'], "%");
		} else {
			$data['mspro_29'] = "No";
		}
	}
*/	
	// STARS FULL (102)
	if ($lend == 102) {
		
		if ($data['ca_specific_uses'] == "R") {
			$data['ms_28a_prog'] = '';
		} else {
			$data['ms_28a_prog'] = $data['ca_units_pct_non_residential'];
		}
		if ($data['ca_relationship'] == 'I') $data['ms_31_prog'] = "No";
		else $data['ms_31_prog'] = "Yes";
		if (isset($data['ms_31b'])) {
			if ($data['ms_31b'] == "Contact Master") {
				$data['ms_31b_prog'] = "Contact Master";
				$data['ms_31b'] = '';
			}
		}
		
		if (isset($data['ms_33a']) && $data['ms_33a'] == "No") {
			$data['ms_33b_prog'] = $data['ca_units_completed'];
			$data['ms_33c_prog'] = $data['ca_const_finished_future'];
		} else {
			$data['ms_33d'] = '';
		}
			
		if ($data['ms_34'] == "Unknown") $data['ms_34a_prog'] = "(Refer to FNMA website.)";
		
		if ($data['ca_utilities_metered'] == 'Yes') {
			$data['ms_38a'] = '';
		} elseif (isset($data['ms_38a']) && $data['ms_38a'] == "See Budget") {
			$data['ms_38_prog'] = "(See budget.)";
		}
		
		if ($data['ca_const_conversion'] == "Yes") {
			// multiple use on some form??
			$data['ms_41_prog'] = $data['ca_const_finished']; 
		} 
		
		if (!isset($data['ms_43b']) || $data['ms_43b'] == 'Plantiff') {
			$data['ms_43d'] = '';
		}
		$data['ca_units_pct_non_residential'] 
			= str_replace("%", "", $data['ca_units_pct_non_residential']); 
		// financial info
		if ($data['ca_fin_reporting_msg'] > '') {
			$data['ca_fin_budget_annual'] = '';
			$data['ca_fin_asmts_annual'] = '';
			$data['ca_fin_reserves_annual'] = '';
			$data['ca_fin_reserves_bal'] = '';
		}
		
		// insurance info
		if ($data['ca_ins_reporting'] != "I") {
			$data['ca_ins_fidelity'] = '';
			$data['ca_ins_fidelity_limit'] = '';
			$data['ca_ins_fidelity'] = '';
			$data['ca_ins_fidelity_limit'] = '';
			$data['ca_ins_liability'] = '';
			$data['ca_ins_liability_limit'] = '';
			$data['ca_ins_prop_replacement'] = '';
			$data['ca_ins_prop_ded'] = '';
			$data['ca_ins_prop_carrier'] = '';
		}
	} // end of STARS (102)
		
	// Special for STARS (26) (condos only)
/*
	FORM HAS BEEN DISABLED
	
	if ($lend == 26) {
		
		$data['mspro_25'] = $data['ms_45'];
		
		// Q34
		if ($data['ca_control_turned_over'] == 'Yes') {
			$data['ca_anticipated_turnover_date'] = '';
		} elseif ($data['ca_control_turned_over'] == 'No') {
			$data['ca_control_turnover_date'] = '';
		}
		
		if ($data['ms_35a'] == "No") {
			// these need to be blank if not needed.
			$data['mspro_35b'] = $data['ca_units_completed'];
			$data['mspro_35c'] = $data['ca_const_finished_future'];
			$data['mspro_35d'] = $data['ca_facilities_incomplete_note'];
		}
		
		if ($data['ms_36'] == "Yes" || $data['ms_36'] == "No") $data['mspro_36a'] = '';
		else $data['mspro_36a'] = "(Refer to FNMA website.)";
		
		if ($data['ca_const_type'] == "C") {
			// multiple use on some form??
			$data['mspro_43a'] = $data['ca_const_year_converted'];  
			// They want month & year.  We only have year.
			$data['mspro_43b'] = $data['ca_const_substantial_rehab'];
		} else {
			$data['mspro_43a'] = '';  
			$data['mspro_43b'] = '';
		}			

		if ($data['ca_commercial_use'] == "No") {
			$data['ca_units_25_pct_non_residential'] = "";
			$data['ca_units_pct_non_residential'] = "";
			$data['ms_46c'] = "";
		} else {
			$data['ca_units_pct_non_residential'] = 
				str_replace("%", "", $data['ca_units_pct_non_residential']);
		}
	} // end of STARS 26
*/		
	// TIAA Bank (91)
	if ($lend == 91) {
		if ($data['ca_fin_delinq_60_count'] == 0) {
			$data['tiaa_7C_prog'] = 'No';
			$data['tiaa_7Cb_prog'] = '';
		} else {
			$data['tiaa_7C_prog'] = 'Yes';
			$data['tiaa_7Cb_prog'] = $data['ca_fin_delinq_60_count'];
		}
		$txt = "7C is " . $data['tiaa_7C_prog'] . "   7Cb is " . $data['tiaa_7Cb_prog'];
//		die($txt);
	}

	// Umpqua Bank
	if ($lend == 31) {	
		// Established versus New projects: Blank whichever unit counts don't apply.
		if ($established) {
		 // This is an Established project.
			$data['umpro_4a1']	= $data['ca_units_planned'];
			$data['umpro_4b1']	= $data['ca_units_owner'];
			$data['umpro_4c1']	= $data['ca_units_investor'];
			$data['umpro_4d1']	= '';
			$data['umpro_4e1']	= '';
			$data['umpro_4f1']	= '';
			$data['umpro_4g1']	= '';
			$data['umpro_4h1']	= '';
			$data['umpro_4i2']	= '';
			$data['umpro_4a2']	= "(n/a)";
			$data['umpro_4b2']	= "(n/a)";
			$data['umpro_4c2']	= "(n/a)";
			$data['umpro_4d2']	= '';
			$data['umpro_4e2']	= '';
			$data['umpro_4f2']	= '';
			$data['umpro_4g2']	= '';
			$data['umpro_4h2']	= '';
			$data['umpro_4i2']	= '';
		} else {
			// this is New Construction
			$data['umpro_4a1']	= '';
			$data['umpro_4b1']	= '';
			$data['umpro_4c1']	= '';
			$data['umpro_4d1']	= $data['ca_units_planned'];
			$data['umpro_4e1']	= $data['ca_units_completed'];
			$data['umpro_4f1']	= $data['subject_phase_contract_project'];
			$data['umpro_4g1']	= $data['ca_units_conveyed'];
			$data['umpro_4h1']	= $data['ca_units_owner'];
			$data['umpro_4i1']	= $data['ca_units_investor'];
			$data['umpro_4a2']	= '';
			$data['umpro_4b2']	= '';
			$data['umpro_4c2']	= '';
			$data['umpro_4d2']	= $data['subject_phase_planned'];
			$data['umpro_4e2']	= $data['subject_phase_completed'];
			$data['umpro_4f2']	= $data['subject_phase_contract'];
			$data['umpro_4g2']	= $data['subject_phase_conveyed'];
			$data['umpro_4h2']	= $data['subject_phase_owner'];
			$data['umpro_4i2']	= $data['subject_phase_investor'];
		}
	}
	
	// United Wholesale Mortgage (78)
	if ($lend == 78) {
		// Q II-3(a), (b) & (c)
		if ($data['uwm_II_3'] == 'No') {
			$data['uwm_II_3a_prog'] = '';
			$data['hotel_desk'] = '';
			$data['ca_loan_maid_or_food'] = '';
		} else {
			if ($data['ca_loan_ineligible2'] == 'Yes' || $data['ca_rental_services_provided'] == 'Yes'
					|| $data['hotel_advertising'] == 'Yes') {
				$data['uwm_II_3a_prog'] = 'Yes';
			} else {
				$data['uwm_II_3a_prog'] = 'No';
			}
		}
		
		// Q III-1
		if ($data['uwm_III_1'] == 'Yes') {
			$data['uwm_III_1g_prog'] = "(No representation.)";	// (g)
		} else {
			$data['ca_const_year_built'] = '';
			$data['ca_const_year_converted'] = '';
			$data['ca_const_substantial_rehab'] = '';
			$data['ca_const_engineers_report'] = '';
			$data['ca_const_repairs_complete'] = '';
			$data['uwm_III_1f'] = '';
		}
		
		// Q IV-3
		// ca_lit_suits_filed_msg only has info if lit_suits_filed is 'S' or 'B'
		$tst = $data['ca_lit_suits_filed']; 
		if ($tst == 'No') {
			$data['uwm_IV_3_prog'] = '';
			$data['lit_atty_name'] = '';
			$data['lit_atty_phone'] = '';
			
		} elseif ($tst == "(See included document.)") {
			$data['ca_lit_suits_filed'] = "";
			$data['uwm_IV_3_prog'] = $tst;
			$data['lit_atty_name'] = '';
			$data['lit_atty_phone'] = '';
			
		} else {
			$data['uwm_IV_3_prog'] = "(See cover page.)";
			$data['ca_lit_suits_filed'] = "Yes";
			if ($data['lit_atty_name'] == "(n/a)") {
				$data['lit_atty_name'] = "(Contact management.)";
				$data['lit_atty_phone'] = '';
			}
		}
	} // end of United Wholesale Mortgage (78)

	// US Bank Condo (153)
	if ($lend == 153) {
		// Q18
		if (!isset($data['utilities_none'])) $data['utilities_none'] = 'No';
		if ($data['utilities_none'] == 'Yes') {
			$data['usbc_18g_prog'] = 'No';
			$data['usbc_18g_text_prog'] = '';
		} else {
			$a = array("ac" => "A/C", "heat" => "Heat", "irrigation" => "Irrigation",
				"landscaping" => "Landscaping", "mowing" => "Mowing", "pest" => "Pest Control",
				"snow" => "Snow Removal", "telephone" => "Telephone", "trash" => "Garabe Service",
				"other" => "Other");
			$val = 'No';
			$txt = '';
			foreach ($a as $i => $v) {
				if (isset($data["utilities_" . $i]) && $data["utilities_" . $i] == 'Yes') {
					$val = "Yes";
					$txt .= ", " . $v;
				}
			}
			$txt = trim($txt, ", ");
			$data['usbc_18g_prog'] = $val;
			$data['usbc_18g_text_prog'] = $txt;
			$fmts['usbc_18g_text_prog'] = array(
				'fmt_type'		=> 2,
				'fmt_width' 	=> 30, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked' 	=> '',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '',
				'fmt_title'		=> 'Question 18',
				'fmt_text'		=> 'Utilities paid by the HOA for the benefit of the unit owners other '
					. 'than Water, Sewer, Electricity, Gas, Cable, or Internet:'
			);
		}
		
		// Q32 (new 04/16/2022)
		$v = 'No';
		if (isset($data['usbc_32a']) && $data['usbc_32a'] == 'Yes') $v = 'Yes';
		if (isset($data['usbc_32b']) && $data['usbc_32b'] == 'Yes') $v = 'Yes';
		if (isset($data['usbc_32c']) && $data['usbc_32c'] == 'Yes') $v = 'Yes';
		$data['usbc_32_prog'] = $v;
		
		// Q33 (old Q30)
		$v = 'No';
		// These are listed in order fields are shown in Adobe Pro
		if ($data['hotel_shortterm'] == 'Yes') 						$v = 'Yes';
		if ($data['hotel_phone'] == 'Yes') 							$v = 'Yes';
		if (isset($data['usbc_33e']) && $data['usbc_33e'] == 'Yes') $v = 'Yes';
		if (isset($data['usbc_33g']) && $data['usbc_33g'] == 'Yes') $v = 'Yes';
		if ($data['hotel_maid'] == 'Yes') 							$v = 'Yes';
		if (isset($data['usbc_33h']) && $data['usbc_33h'] == 'Yes') $v = 'Yes';
		if (isset($data['usbc_33d']) && $data['usbc_33d'] == 'Yes') $v = 'Yes';
		if ($data['hotel_bellman'] == 'Yes') 						$v = 'Yes';
		if ($data['hotel_concierge'] == 'Yes') 						$v = 'Yes';
		if ($data['hotel_registration'] == 'Yes') 					$v = 'Yes';
		if (isset($data['usbc_33k']) && $data['usbc_33k'] == 'Yes') $v = 'Yes';
		if (isset($data['usbc_33l']) && $data['usbc_33l'] == 'Yes') $v = 'Yes';
		$data['usbc_33_prog'] = $v;
	} // end of US Bank Condo (153)
	
	// Quicken (12)
	if ($lend == 12) {
		// Q 23
		
		if ($data['ord_transfer'] == 'Yes') {
			if ($exit_fees == 0) {
				$data['ql_23_prog'] = 'No';
			} else {
				$data['ql_23_prog'] = 'Yes';
				$data['ql_23a_prog'] = "$" . number_format($exit_fees, 2);
			}	
		}
	} // end of Quicken
	

// Build the CAM's full address:
	$data['cam_full_address'] = $data['cam_addr'] . ", " . $data['cam_csz'];

// BLANK lit_atty_ FIELDS IF LITIGATION IS 'NO'
	if ($data['ca_lit_suits_filed'] == 'No') {
		$data['lit_atty_name'] = '';
		$data['lit_atty_addr'] = '';
		$data['lit_atty_csz'] = '';
		$data['lit_atty_phone'] = '';
		$data['lit_atty_fax'] = '';
		$data['lit_atty_email'] = '';
		$data['lit_atty_URL'] = '';
	}

// SAVE ca_lit_suits_filed_text to lit_cover_text.
	$data['lit_cover_text'] = $data['ca_lit_suits_filed_text'];	
	
// BUILD THE COMMENTS FOR THE COVER PAGE
	// New text added 2018-06-28 to top of comments.
	// As this goes at top, any default comments are saved and $data['comments'] is cleared.
	
	if (!isset($data['comments'])) $data['comments'] = '';
		
	$comments_hold = $data['comments'];
	$comments = '';
	
	if (GoodDate($data['ord_delivered_time'])) {
		$comments = chr(10) . 'CHANGES SINCE PREVIOUS DELIVERY' . chr(10);
		$txt = "    " . str_replace(chr(10), chr(10) ."    ", $data['ord_version_notes']);
		$comments .= $txt . chr(10);
	}
	
	$comments .= chr(10) . 'FANNIE MAE OWNERSHIP INFORMATION' . chr(10);
	$txt = '';
	if ($data['ord_home_declarant'] == 'Yes') {
		$txt .= "This home/unit is owned by the declarant." . chr(10);
	} else {
		$txt .= "This home/unit is NOT owned by the declarant." . chr(10);
		$val = $data['ord_seller_units'];
		if ($val == '(ukn)') {
			$txt .= "It is unknown how many units in this association are owned by the seller." 
				. chr(10); 
		} elseif ($val == 1) {
			$txt .= "The seller owns only this single home/unit in this association." . chr(10);
		} else {
			if ($data['ca_units_conveyed'] == 0) {
				$pct = "??";
			} else {
				$pct = round($data['ord_seller_units'] / $data['ca_units_conveyed'] * 100, 3);
			}
			$txt .= "The seller currently owns " . $data['ord_seller_units'] 
				. " homes/units in this association, representing " . $pct 
				. "% of the conveyed homes/units." . chr(10);
		}
		
		$val = $data['ord_seller_exempt'];
		if ($val == '(ukn)') {
			$txt .= "It is unknown how many homes/units owned by the seller are exempted by Fannie Mae."  . chr(10); 
		} elseif ($val == "0") {
			$txt .= "None of the units owned by this seller are exempted by Fannie Mae." . chr(10);
		} elseif ($val == "1") {
			if ($data['ord_seller_units'] == "1") {
				$txt .= "The subject home/unit is exempted by Fannie Mae." . chr(10);
			} else {
				$txt .= "The seller owns one home/unit that is exempted by Fannie Mae." . chr(10);
			}
		} else {
			$txt .= "The seller owns " . $val . " homes/units that are exempted by Fannie Mae." 
				. chr(10);
		}
		
		if ($data['ord_seller_current'] == 'Yes') {
			$txt .= "The seller is current on all assessments for all homes/units owned "
				. "in this association." . chr(10);
		} elseif ($data['ord_seller_current'] == 'No') {
			$txt .= "  The seller is NOT current on all assessments for all homes/units owned "
				. "in this association." . chr(10);
		} elseif ($data['ord_seller_current'] == "(Unknown)") {
			$txt .= "It is unknown if the seller is current on all assessments for all homes/units "
				. "owned in this association." . chr(10);
		}
	}
	AddToComments($txt, 1, false);
/* 
	Apply any special formatting. This now applies to ALL fields due to using
	 a single data array and a single formatting array.
		 
	THE FOLLOWING FIELDS ARE NOT TO BE REFORMATTED BY DEFAULT!
	Any PHP logic found in fmt_forced IS applied.  Only the length, lines,
	 and blank_na are bypassed.
*/
	$nochange = array(
		'lender_file',
		
		'ca_alias',
		'ca_name',
		'ca_name_x',
		'ca_addr',
		'ca_city',
		'ca_csz',
		'ca_county',
		'ca_URL',
		
		'ca_master_name',
		'ca_addl_assn_name',
		
		'ca_lit_document_msg',
		
		'ca_ins_agency_name',
		'ca_ins_agency_addr',
		'ca_ins_agency_csz',
		'ca_ins_agency_fax',
		'ca_ins_agency_phone',
		'ca_ins_agency_info',
		'ca_ins_agency_email',
		'ca_ins_fidelity_carrier',
		'ca_ins_prop_carrier',
		
		'cam_name',
		'cam_name2',
		'cam_addr',
		'cam_city',
		'cam_csz',
		'cam_full_address',
		
		'cam_manager_name',
		'cam_cam_contact2',
		'cam_primary_name',
		'cam_primary_email',
		
		'mstr_mgmt_company',
		'mstr_mgmt_addr',
		'mstr_mgmt_csz',
		'mstr_mgmt_phone',
		'mstr_mgmt_email',
		
		'signature_phone',
		'signature_title',
		'signature_email',
		'signature_name',
		
		'ord_home_acct',
		'ord_home_owner',
		'ord_home_addr',
		'ord_home_addr_x',
		'ord_home_full_addr',
		'ord_home_no_unit',
		'ord_home_csz',
		'ord_home_csz_x',
		'ord_home_city',
		'ord_home_county',
		'ord_home_street',
		'FannieMae_20_pct_msg',
		'GSE_lender_name',
		'GSE_lender_contact',
		'GSE_lender_address',
		'GSE_lender_city',
		'GSE_lender_state',
		'GSE_lender_zip',
		'GSE_lender_csz',
		'GSE_lender_email',
		'GSE_lender_fax',
		'GSE_lender_phone',
		
		'home_is_leasehold',
		
		'lit_atty_name',
		'lit_atty_addr',
		'lit_atty_csz',
		'lit_atty_phone',
		'lit_atty_email',
		'lit_cover_text',
		
		'operating_account_balance',
		'reserves_account_balance',
		
		'comments',
		
		'subject_phase_bldgs',
		'subject_phase_completed',
		'subject_phase_incomplete',
		'subject_phase_contract',
		'subject_phase_contract_project',
		'subject_phase_conveyed',
		'subject_phase_declarant',
		'subject_phase_declarant_rented',
		'subject_phase_facilities_complete',
		'subject_phase_facilities_completeYN',
		'subject_phase_for_sale',
		'subject_phase_for_sale_project',
		'subject_phase_investor',
		'subject_phase_offsite',
		'subject_phase_owner',
		'subject_phase_planned',
		'subject_phase_primary',
		'subject_phase_sales_90',
		'subject_phase_sales_90_project',
		'subject_phase_secondary'
	);
	
	foreach($data as $i => $v) {
		if (!array_key_exists($i, $fmts)
		 && !in_array($i, $nochange)) {
		 	$fmts[$i] = array(
				'fmt_type'		=> 1,
				'fmt_title'		=> '',
				'fmt_width' 	=> 30, 
				'fmt_lines' 	=> 1, 
				'fmt_blanked'	=> '--',
				'fmt_blanked_field'	=> '', 
				'fmt_forced'	=> '');
		}
	}
	
	$comment_text = '';
	$ansrs = array();
	
	foreach ($fmts as $i => $a) {
	
		$addtocover = false;
		if (!array_key_exists($i, $data)) {
			$data[$i] = '';
		}
		$tst = '' . $data[$i];
		$covdata = '';
		extract($a);
		
		if ($fmt_forced > '') {
// trigger_error("Processing format for " . $i);		
			try {
				$tst = eval($fmt_forced);
			} catch (Exception $e) {
				trigger_error("Forced value logic for field " . $i . " has error.");
			}
		}
		
		if (in_array($i, $nochange, true)) {
			// This field is NOT to be further modified.
		} else {
			// apply the special formatting for the answer.
			if ($blankna || $fmt_blanked != "--") {
				$checkit = strtolower($tst);
				if (($blankna && $fmt_blanked == "--") || $fmt_blanked == '(n/a)') {
					if ($checkit == "(n/a)" || $checkit == "na" || 
						 $checkit == "n/a" || $checkit == "(na)") {
						$tst = '';
					}
				} elseif ($fmt_blanked == "(none)") {
					if ($checkit == "(none)" || $checkit == "none") {
						$tst = '';
					}
				} elseif ($fmt_blanked == "Zero" && is_numeric($tst) 
						&& $tst == 0) {
					$tst = '';
				} elseif ($fmt_blanked == 'Yes' || $fmt_blanked == 'No') {
					if (strlen($fmt_blanked_field) > 0 && isset($data[$fmt_blanked_field])) {
						$val = $data[$fmt_blanked_field];
						if ($fmt_blanked == 'Yes') {
							if ($val == 'Y' || $val == 'Yes') {
								$tst = '';
							}
						} elseif ($val == 'N' || $val == 'No') {
							$tst = '';
						}
					}
				}
			}
				
			if (strlen($tst) == 0 || $fmt_width == 0) {
				// no further testing reqd.
				
			} elseif ($fmt_lines == 1) {
				// Create single-line answer from multi-line data.
				// If moved to cover page, original value with any cr/lf is used.
				// If not, oneline value is used.
				$covdata = $tst;
				$tst = str_replace("\r\n", "  ", $tst);
				$tst = str_replace("\n\r", "  ", $tst);
				$tst = str_replace("\n", "  ", $tst);
				$tst = str_replace("\r", "  ", $tst);
				$tst = str_replace(chr(10), "  ", $tst);
				$tst = trim($tst);
				$numlines = 1;
				if (mb_strlen($tst) > $fmt_width) {
					if ($fmt_type == 1) {
						if ($fmt_width > 21) {
							$tst = '(See Lender Report.)';
						} else {
							$tst = 'See Lender Rpt';
						}
						$covdata = '';
					} else {
						$addtocover = true;
					}
				}
			} else {
				// it is a multi-line field. split into words and reassemble.
				$covdata = $tst;
				$tst = TextAreaAssemble($tst, $fmt_width, true, $i);
				// see how many lines resulted.
				$outary = explode("\r\n", $tst);
				$numlines = count($outary);
				if ($numlines > $fmt_lines) {
					if ($fmt_type == 1) {
						if ($fmt_width > 21) {
							$tst = '(See Lender Report.)';
						} else {
							$tst = 'See Lender Rpt';
						}
						$covdata = '';
					} else {
						$addtocover = true;
					}
				}
			} // end of else multi-line
		} // end of not in don't format list.
		
		// Add too-long special question answers to cover sheet.
		if ($addtocover && $covdata > '') {
			// set value to print on form.
			if ($fmt_width > 17) {
				$tst = "(See Cover Sheet.)";
			} else {
				$tst = "See Cover";
			}
			
	// BOTH title AND question can contain HTML!
	// This should have been fixed when lender_questions record was read.
			$titl = '';
			if (!array_key_exists('fmt_title', $a)) {
				$fmt_title = '';
			}
			if (!array_key_exists('fmt_text', $a)) {
				$fmt_text = '';
			}
			if (strlen($fmt_title) > 0) {
				$titl = $fmt_title . " - ";
			} else {
				// use the field name for the title
				$p = strpos($i, "_");
				if ($p !== false) {
					$titl = "Question " . substr($i, $p+1) . " - ";
				} else {
					$titl = $i . " - ";
				}
			}
			$titl .= $fmt_text;
			$ansrs[] = array($titl, $covdata);
		} // end of create comment
		
		$data[$i] = $tst;
		
	}  // end of foreach $fmts
	
	unset($nochange);
	
	// $ansrs holds answers that won't fit on form.
	if (count($ansrs) > 0) {
		$comments .= 'ANSWERS THAT WOULD NOT FIT ON YOUR FORM' . chr(10);
		foreach($ansrs as $ary) {
			AddToComments($ary[0], 1, false);
			AddToComments($ary[1], 2);
		}
//		$comments .= chr(10);
	}
	
	if (strlen($comments_hold) > 0) {
		$comments .= "OTHER INFORMATION" .chr(10);
		AddToComments($comments_hold, 1);
	}
	
	// Master Association
	if ($data['ca_relationship'] == "S") {
	
		$comments .= "MASTER ASSOCIATION" . chr(10);
		$txt = "Contact the Master Association for its information:";
		AddToComments($txt, 1, false);
		
		$txt = $data['ca_master_name'];
		if (strlen($data['mstr_mgmt_company']) > 0) {
			$txt .= chr(10) . $data['mstr_mgmt_company'];
		}
		if (strlen($data['mstr_mgmt_addr']) > 0) {
			$txt .= chr(10) . $data['mstr_mgmt_addr'];
		}
		if (strlen($data['mstr_mgmt_csz']) > 0) {
			$txt .= chr(10) . $data['mstr_mgmt_csz'];
		}
		if (strlen($data['mstr_mgmt_phone']) > 0) {
			$txt .= chr(10) . 'Phone: ' . $data['mstr_mgmt_phone'];
		}
		if (strlen($data['mstr_mgmt_email']) > 0) {
			$txt .= chr(10) . 'Email: ' . $data['mstr_mgmt_email'];
		}
		if (strlen($data['mstr_mgmt_URL']) > 0) {
			$txt .= chr(10) . 'Website: ' . $data['mstr_mgmt_URL'];
		}
		
		AddToComments($txt, 2);
	}

	// Special Assessment message.
	if ($data['ca_fin_special_now'] == "Y" && $data['ca_closing_spcl_asmt'] == "Y") {
		$comments .= "SPECIAL ASSESSMENTS" . chr(10);
		$txt = "This association requires that any outstanding Special "
			. "Assessment balance for this home/unit be paid prior to transfer.";
		AddToComments($txt, 1);
	}
	
	// Litigation
	$comments .= "LITIGATION" . chr(10);
	$litval = $data['ca_lit_suits_filed'];
	$litmsg = $data['ca_lit_suits_filed_msg'];
	$littxt = $data['lit_cover_text'];
	
	$txt = "Unless specified otherwise, any 'Litigation' shown does not include normal "
		. "assesment collection/foreclosure activities.";
	AddToComments($txt, 1, false);	
	if ($litmsg == "(See note.)") {	
		$txt = "There is no litigation that has actually been filed, but please note the following:";
		AddToComments($txt, 1, false);
		AddToComments($littxt, 2);
		
	} elseif ($litmsg == "(See attached.)") {
		$txt = "See the included document for information related to litigation involving this association.";
		AddToComments($txt, 1);
		
	} elseif ($litval == "Yes") {
		$txt = "The association is involved in the following litigation:";
		AddToComments($txt, 1, false);
		AddToComments($littxt, 2);
		
	} else {
		$txt = "There is no current litigation involving this association.";
		AddToComments($txt, 1);
	}
		
	// Financial Info
	$fin = $data['ca_fin_reporting'];
	if ($fin != "V") {
		$comments .= "FINANCIAL INFORMATION" . chr(10);
		if ($fin == "B") {
			$txt = "The only financial information that can be provided is the included "
				. "budget.";
		} elseif ($fin == "F") {
			$txt = "The only financial information that can be provided is the included "
				. "financials.";
		} else {
			$txt = "(No match for financial reporting code '" . $data['ca_fin_reporting']
				. "'.)";
		}
		AddToComments($txt, 1);
	}
						
	// Insurance Info
	$comments .= "INSURANCE INFORMATION" . chr(10);
	$val = $data['ca_ins_reporting'];
	// Build the Agency Info.
	$txt2 = '';
	if ($data['ca_ins_agency_contact'] > '') $txt2 .= $data['ca_ins_agency_contact'];
	if ($data['ca_ins_agency_name'] > '') 	$txt2 .= chr(10) . $data['ca_ins_agency_name'];
	if ($data['ca_ins_agency_addr'] > '') 	$txt2 .= chr(10) . $data['ca_ins_agency_addr'];
	if ($data['ca_ins_agency_csz'] > '') 	$txt2 .= chr(10) . $data['ca_ins_agency_csz'];
	if ($data['ca_ins_agency_phone'] > '') 
		$txt2 .= chr(10) . 'Phone: ' . $data['ca_ins_agency_phone'];
	if ($data['ca_ins_agency_fax'] > '') 
		$txt2 .= chr(10) . 'Fax:   ' . $data['ca_ins_agency_fax'];
	if ($data['ca_ins_agency_email'] > '') 
		$txt2 .= chr(10) . 'Email: ' . $data['ca_ins_agency_email'];
	$txt2 = trim($txt2, chr(10));
	
	if ($val == "C") {
		// agency info is not present.
		$txt = "See the included insurance certificate(s) for all "
			. "insurance information.";
		AddToComments($txt, 1);
			
	} elseif ($val == 'A') {
		$txt = "Management does not have information on specific types "
			. "of insurance carried, carriers, coverages, or policy numbers. ";
		if (strlen($txt2) > 0) {
			$txt .= "You should contact the insurance agency for all insurance "
			. "information:";
			AddToComments($txt, 1, false);
			AddToComments($txt2, 2);
		} else {
			AddToComments($txt, 1, false);
		}	
	} else {
		if ($data['cam_id'] == 6) {
			$txt = "Contact the insurance agency to obtain Master Insurance Binder:";
		} else {
			$txt = "Insurance agency contact information:";
		}
		AddToComments($txt, 1, false);
		AddToComments($txt2, 2);
	} // end of Insurance Info
	
	// Conversion info
	if ($data['ca_const_engineers_report'] == "U" || $data['ca_const_repairs_complete'] == "U") {
		$comments .= "CONVERSION INFORMATION" . chr(10);
		if ($data['ca_const_engineers_report'] == "U") {
			$txt = "No engineer's report for the converted building(s) is "
				.	"available.";
		}
		if ($data['ca_const_repairs_complete'] == "U") {
			if (strlen($txt) > 0) $txt .= chr(10);
			$txt .= "No representation is made by management regarding repairs"
				.	" affecting the safety, soundness, or structural integrity of"
				.	" the converted building(s)."; 
		}
		AddToComments($txt, 1);
	}
	
	// Phasing & Developer info.
	// Build developer info.
	$devtxt = '';
	if (strlen($data['ca_const_developer_name']) > 0) {
		$devtxt = $data['ca_const_developer_name'];
	}
	if (strlen($data['ca_const_developer_phone']) > 0
	 && $data['ca_const_developer_phone'] != "(unknown)") {
		if (strlen($devtxt) > 0) $devtxt .= chr(10);
		$devtxt .= 'Phone: ' . $data['ca_const_developer_phone'];
	}
	if (strlen($data['ca_const_developer_email']) > 0
	 && $data['ca_const_developer_email'] != "(unknown)") {
		if (strlen($devtxt) > 0) $devtxt .= chr(10);
		$devtxt .= 'Email: ' . $data['ca_const_developer_email'];
	}
	
	$type = $data['ca_const_phasing_type'];
	$legal = $data['ca_const_phasing_legal'];
	if ($legal == '') {
		if ($type == 'Y' || $type == 'C') $legal = 'Yes';
		else $legal = "(Unknown)";
	}
	if (!$lender_phasing) $legal = 'No';
		
	if ($lender_phasing) {
		$comments .= "PHASING INFORMATION" . chr(10);
		if ($legal == 'No') {
			$txt = "This project is not legally phased so no 'Subject Phase' information is provided.";
			AddToComments($txt, 1);
				 
		} elseif ($legal == '(Unknown)') {
			$txt = "It is unknown if this project was legally phased but it is no longer "
				. "subject to phasing, annexation, or add-ons. Therefore, no 'Subject Phase' information "
				. "is provided. If further details are needed, contact the Developer";
			if (strlen($devtxt) > 0) {
				$txt .= ":";
				AddToComments($txt, 1, false);
				AddToComments($devtxt, 2);
			} else {
				$txt .= ".";
				AddToComments($txt, 1);
			}

		} else {
			// legal is Yes
			$val = $data['ca_const_phasing_type'];
			if ($val == "C") {
				$txt = "This project is legally phased but you must contact the developer for "
					. "all phasing information";
				if (strlen($devtxt) > 0) {
					$txt .= ":";
					AddToComments($txt, 1, false);
					AddToComments($devtxt, 2);
				} else {
					$txt .= ".";
					AddToComments($txt, 1);
				}
			} elseif ($val == "N") {
				$txt = "This association was legally phased but is no longer subject to phasing, "
					. "annexation, or add-ons. Therefore, no 'Subject Phase' information is provided. "
					. "If further information is needed, contact the Developer";
				if (strlen($devtxt) > 0) {
					$txt .= ":";
					AddToComments($txt, 1, false);
					AddToComments($devtxt, 2);
				} else {
					$txt .= ".";
					AddToComments($txt, 1);
				}
			} else {
				// Subject to phasing is 'Yes'.
				$notes = $data['ca_const_phasing_text'];
				if (strlen($notes) > 0 && $notes != "(n/a)" && $notes != "(none)") {
					AddToComments($notes, 1, false);
				}
				$txt = "The association cannot provide any other details on any phase other than "
					. "the phase in which the subject unit is located. If more information is required, " 						. "contact the developer";
				if (strlen($devtxt) > 0) {
					$txt .= ":";
					AddToComments($txt, 1, false);
					AddToComments($devtxt, 2);
				} else {
					$txt .= ".";
					AddToComments($txt, 1);
				}
			} // end of tests on $val
		} // end of legal is Yes
	} // end of is lender_phasing
		
	if (strlen($devtxt) > 0 && $legal == 'No') {
		// no phasing info on the form or not printed above.
		$comments .= "DEVELOPER INFORMATION" . chr(10);
		AddToComments($devtxt, 2);
	}
	
	$comments .= "MEMBER PRIVACY" . chr(10);
	$txt = "It is a violation of management's privacy policy and/or of state statutes for us to release "
		.	"the personal information, including names, of the members of any association.";
	AddToComments($txt, 2);
	
	$data['comments'] = html_entity_decode($comments);
	
// End of creating comments

	// Create the file paths
	$txt = $_SERVER['DOCUMENT_ROOT'];
	$postUrl = 'https://www.resaledocpro.com/adi/software/Setasign-save.php'; 
	
	if (stripos($outPath, "draft") !== false) {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\adi\\lenderdrafts\\" . $data['lender_file'];
	} else {
		$formPath = $_SERVER['DOCUMENT_ROOT'] . "\\adi\\lenderforms\\" . $data['lender_file'];
	}

	if (!is_file($formPath)) {
		clearstatcache(true);
		trigger_error("Missing Custom Lender Form: " . $formPath);
		unset($data);
		return "Custom Lender Form not found.";
	}
	clearstatcache(true);

	require_once('SetaPDF/Autoload.php');
	
	$writer = new SetaPDF_Core_Writer_File($outPath);
	$document = SetaPDF_Core_Document::loadByFilename($formPath, $writer);
	
	$formFiller = new SetaPDF_FormFiller($document);
	$fields = $formFiller->getFields();
	
	foreach ($data AS $name => $value) {
		if (isset($fields[$name])) {
			$field = $fields[$name];
			try {
			    $field->setValue($value, "WinAnsi");
			} catch (Exception $e) {
				// debug invalid field values for checboxes
				#var_dump($name);
				#var_dump($value);
				#var_dump($field->getButtons());
				#throw $e;
			}
		}
	}
	$fields->flatten();
	$document->save()->finish();
	unset($data);
	return "success";
}
