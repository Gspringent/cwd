<?php
include_once("adiInclude.php");

/* 
	We receive addresses that have house number, street and unit all together. This must be
	parsed into separate fields. 
	
	All "sections", "blocks", "lots", "parking", "space", "garage", "parcels", etc., fail unless
		used as a "unit" for a valid address.
	These will require additional coding that can be added later, if needed.
		
CODING NOTES:
	Some entries (primarily HMC & PMC) have parenthetical info following street type.  
	Don't know nature, maybe lot number, but check for it and remove because it will 
	otherwise become the unit.
	
	Case is set when elements are examined for type.
	
	Retain periods in middle of address for "St. Vincent" and others.  Note that it's possible
	for these to be trapped as a street type, but only if there is no valid street type after.
			
	A valid unit number of "N", "S", "E" or "W" may become a post-directional.  Only way to 
	prevent is for client to add "Unit", "#", etc. before it.

2023-03-22
	Was not checking for abbr as part of street name. Added.
2023-03-20
	Added "Parking" elements to apts array.
*/

function MidWestern($str='')
{
	// must start with a number, end with a letter, have no dashes, 
	//	and all letters must be directionals and separated by numbers.
	if (strlen($str) < 5) 							return false;
	if (!is_numeric(substr($str,0,1))) 				return false;
	if (!ctype_alpha(substr($str, strlen($str)-1)))	return false;

	$last = "digit";
	for ($x=1; $x<strlen($str); $x++) {
		$tst = substr($str,$x,1);
		if (is_numeric($tst)) {
			$last = "digit";
		} else {
			if($last == "alpha") return false;
			if(!array_key_exists($tst, $dirs)) return false;
			$last = "alpha";
		}
	}
	return true;
}

function IC($str) 
{
	return ucfirst(strtolower($str));
}

function PackArray($ary)
{
	$a = array();
	foreach($ary as $i => $v) {
		$a[] = $v;
	}
	return $a;
}

function ParseAddress($addr='', $csz='', $force_upper_case=false)
{
/*
	Returns a string if an error occurs or an array of house, street, unit, city, state, zip
	The address string is required, city/state/zip is optional. If not provided, blanks are
	returned for those fields.
*/
	if (strlen($addr) == 0) return "No address provided.";

	// initialize the working fields.
	$number	= '';
	$street	= '';
	$unit	= '';
	$city	= '';
	$state	= '';
	$zip	= '';
	$a 		= array();

	// build array for street abbreviations.
	// IF EVER NEEDED, ADD US TERRITORIES AND/OR CANADIAN ENTRIES.
	$states = array();
	$conn = ConnectDB();
	$sql = "SELECT StateAbbr, Caps, Alt FROM lu_states "
		.	'WHERE Country = "USA" AND Filter = "States"'
		.	' AND NOT StateAbbr = "--"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Bad query for state info:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Bad query for state info.";
	} else {
		while($row = mysqli_fetch_row($qry)) {
			$states[$row[0]] = array($row[1], $row[2]);
		}
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
	
	// Remember that there can be multiple street name, e.g. "Avenue Way".  Only the last
	//	one should be abbreviated.
	$abbrs = array(
		"Alley"		=> "Alley",
		"Aly"		=> "Alley",
		"Av" 		=> "Ave",		
		"Ave"		=> "Ave",
		"Avenue"	=> "Ave",
		"Bend"		=> "Bend",
		"Blvd"		=> "Blvd",
		"Boulevard"	=> "Blvd",
		"Br"		=> "Branch",
		"Branch"	=> "Branch",
		"Byp"		=> "Byp",
		"Bypass"	=> "Byp",
		"Cir"		=> "Cir",
		"Circle"	=> "Cir",
		"Cr"		=> "Cir",
		"Cove"		=> "Cove",
		"Cv"		=> "Cove",			// clients don't like "cv"
		"Court"		=> "Ct",
		"Crt"		=> "Ct",
		"Ct"		=> "Ct",
		"Center"	=> "Ctr",
		"Centre"	=> "Ctr",
		"Ctr"		=> "Ctr",
		"Creek"		=> "Crk",
		"Crk"		=> "Crk",
		"Ck"		=> "Crk",
		"Crossing"	=> "Crossing",
		"Xing"		=> "Crossing",		// clients don't like "xing"
		"Dr"		=> "Dr",
		"Drive"		=> "Dr",
		"Drv"		=> "Dr",
		"End"		=> "End",
		"Expressway"=> "Expy",
		"Expsy"		=> "Expy",
		"Expy"		=> "Expy",
		"Glen"		=> "Glen",
		"Heights"	=> "Hts",
		"Hgts"		=> "Hts",
		"Highway"	=> "Hwy",
		"Hwy"		=> "Hwy",
		"Hts"		=> "Hts",
		"Hill"		=> "Hill",
		"Hl"		=> "Hill",
		"Hollow"	=> "Hollow",
		"Holw"		=> "Hollow",
		"Hollows"	=> "Hollows",
		"Holws"		=> "Hollows",
		"Is"		=> "Is",
		"Island"	=> "Is",
		"Jct"		=> "Jct",
		"Jnct"		=> "Jct",
		"Junction"	=> "Jct",
		"Lake"		=> "Lake",
		"Lk"		=> "Lake",
		"Lke"		=> "Lake",
		"Lane"		=> "Ln",
		"Ln"		=> "Ln",
		"Lne"		=> "Lne",
		"Loop"		=> "Loop",
		"Lp"		=> "Loop",
		"Mi"		=> "Mill",
		"Mill"		=> "Mill",
		"Mount"		=> "Mount",
		"Mt"		=> "Mount",
		"Mountain"	=> "Mtn",
		"Mtn"		=> "Mtn",
		"Parkway"	=> "Pkwy",
		"Pkwy"		=> "Pkwy",
		"Pky"		=> "Pkwy",
		"Path"		=> "Path", 
		"Pth"		=> "Path",
		"Passage"	=> "Passage",
		"Psge"		=> "Passage",
		"Place"		=> "Pl",
		"Pl"		=> "Pl",
		"Plc"		=> "Pl",
		"Plantation"=> "Plantation",	// Not a standard USPS abbr, but needed for
		"Planta"	=> "Plantation",	// spelling corrections.
		"Plantat"	=> "Plantation",
		"Plantati"	=> "Plantation",
		"Plaza"		=> "Plz",
		"Plz"		=> "Plz",
		"Pz"		=> "Plz",
		"Point"		=> "Pt",
		"Pt"		=> "Pt",
		"Pointe"	=> "Pointe",
		"Rdg"		=> "Rdg",
		"Rg"		=> "Rdg",
		"Ridge"		=> "Rdg",
		"Rd"		=> "Rd",
		"Road"		=> "Rd",
		"Row"		=> "Row",
		"Run"		=> "Run",
		"Sq"		=> "Sq",
		"Sqr"		=> "Sq",
		"Square"	=> "Sq",
		"St"		=> "St",
		"Street"	=> "St",
		"Str"		=> "St",
		"Sta"		=> "Sta",
		"Station"	=> "Sta",
		"Stn"		=> "Sta",
		"Ter"		=> "Ter",
		"Terrace"	=> "Ter",
		"Trc"		=> "Ter",
		"Trace"		=> "Trace",
		"Trce"		=> "Trace",
		"Tnpk"		=> "Tpke",
		"Tpke"		=> "Tpke",
		"Turnpike"	=> "Tpke",
		"Turn"		=> "Turn",
		"Tl"		=> "Trl",
		"Tr"		=> "Trl",
		"Trail"		=> "Trl",
		"Trl"		=> "Trl",
		"View"		=> "View",
		"Vw"		=> "View",
		"Vu"		=> "View",
		"Val"		=> "Vly",
		"Valley"	=> "Vly",
		"Vly"		=> "Vly",
		"Walk"		=> "Walk",
		"Village"	=> "Village",
		"Vlg"		=> "Village",
		"Way"		=> "Way",
		"Wy"		=> "Way",
		"Wynd"		=> "Wynd",		// PMC
		"Common"	=> "Cmn",
		"Commons"	=> "Commons",
		"Gardens"	=> "Gardens",
		"Woods"		=> "Woods"
	);
	
	// converts standardized abbreviation to spelled out.
	// This is used to correct "double types", "1234 Simms Avenue Rd"
	$abbrs_rev = array(
		"Alley"		=> "Alley",
		"Ave"		=> "Avenue",
		"Bend"		=> "Bend",
		"Blvd"		=> "Boulevard",
		"Branch"	=> "Branch",
		"Byp"		=> "Bypass",
		"Cir"		=> "Circle",
		"Cmn"		=> "Common",
		"Commons"	=> "Commons",
		"Cove"		=> "Cove",
		"Ct"		=> "Court",
		"Ctr"		=> "Center",
		"Crk"		=> "Creek",
		"Crossing"	=> "Crossing",
		"Dr"		=> "Drive",
		"End"		=> "End",
		"Expy"		=> "Expressway",
		"Gardens"	=> "Gardens",
		"Gdns"		=> "Gardens",
		"Glen"		=> "Glen",
		"Hts"		=> "Heights",
		"Hwy"		=> "Highway",
		"Hill"		=> "Hill",
		"Hollow"	=> "Hollow",
		"Hollows"	=> "Hollows",
		"Is"		=> "Island",
		"Island"	=> "Island",
		"Jct"		=> "Junction",
		"Lake"		=> "Lake",
		"Ln"		=> "Lane",
		"Mi"		=> "Mill",
		"Mill"		=> "Mill",
		"Loop"		=> "Loop",
		"Mount"		=> "Mount",
		"Mtn"		=> "Mountain",
		"Pkwy"		=> "Parkway",
		"Path"		=> "Path", 
		"Passage"	=> "Passage",
		"Pl"		=> "Place",
		"Plantation"=> "Plantation",	
		"Plz"		=> "Plaza",
		"Pt"		=> "Point",
		"Pointe"	=> "Pointe",
		"Rdg"		=> "Ridge",
		"Rd"		=> "Road",
		"Row"		=> "Row",
		"Run"		=> "Run",
		"Sq"		=> "Square",
		"St"		=> "Street",
		"Sta"		=> "Station",
		"Ter"		=> "Terrace",
		"Trace"		=> "Trace",
		"Tpke"		=> "Turnpike",
		"Turn"		=> "Turn",
		"Trl"		=> "Trail",
		"View"		=> "View",
		"Vly"		=> "Valley",
		"Walk"		=> "Walk",
		"Village"	=> "Village",
		"Way"		=> "Way",
		"Woods"		=> "Woods"
	);
	
	$apts = array(
		"#Suite"	=> "Ste",
		"#"			=> "",
		","			=> "",
		"Apt"		=> "",
		"Apt#"		=> "",
		"Apart"		=> "",
		"Apartment"	=> "",
		"Unit"		=> "",
		"Unit#"		=> "",
		"Ph"		=> "PH",
		"Ph#"		=> "PH",
		"Ph-"		=> "PH",
		"Penthouse" => "PH",
		"Room"		=> "Rm",
		"Room#"		=> "Rm",
		"Rm"		=> "Rm",
		"Rm#"		=> "Rm",
		"Suite"		=> "Ste",
		"Suite#"	=> "Ste",
		"Ste"		=> "Ste",
		"Ste#"		=> "Ste",

// These are specific to our clients. 	
// They may or may not be followed by a value, e.g. "Hanger 4".
		"Basement"	=> "Bsmt",
		"Bsmt"		=> "Bsmt",
		"Block"		=> "Block",
		"Cabana"	=> "Cabana",
		"Cabanna"	=> "Cabana",		// common mis-spelling
		"Cabin"		=> "Cabin",
		"Dock"		=> "Dock",
		"Garage"	=> "Garage",
		"Gar"		=> "Garage",
		"Hanger"	=> "Hanger",
		"Lobby"		=> "Lobby",
		"Lby"		=> "Lobby",
		"Locker"	=> "Locker",
		"Lockup"	=> "Lockup",
		"Lot"		=> "Lot",
		"Parcel"	=> "Parcel",
		"#Parking"	=> "Parking",
		"Parking#"	=> "Parking",
		"Parking"	=> "Parking",
//		"Park"		=> "Parking",		// THIS CAN ALSO BE A STREET TYPE
		"Prkg"		=> "Parking",
		"Section"	=> "Section",
		"Slip"		=> "Slip",
		"Space"		=> "Space",
		"Storage"	=> "Storage",
		"Store"		=> "Storage",
		"Tract"		=> "Tract",
		"Trct"		=> "Tract"
//		"Tr"		=> "Tract"			// THIS CAN ALSO BE A STREET TYPE
	);
	
	// Directionals may also be street names or unit numbers.
	$dirs = array(
		"N"			=> "N",
		"n"			=> "N",
		"North"		=> "N",
		
		"S"			=> "S",
		"s"			=> "S",
		"South"		=> "S",
		
		"E"			=> "E",
		"e"			=> "E",
		"East"		=> "E",
		
		"W"			=> "W",
		"w"			=> "W",
		"West"		=> "W",
		
		"NE"		=> "NE",
		"ne"		=> "NE",
		"Ne"		=> "NE",
		"Northeast" => "NE",
		
		"NW"		=> "NW",
		"nw"		=> "NW",
		"Nw"		=> "NW",
		"Northwest" => "NW",
		
		"SE"		=> "SE",
		"se"		=> "SE",
		"Se"		=> "SE",
		"Southeast" => "SE",
		
		"SW"		=> "SW",
		"sw"		=> "SW",
		"Sw"		=> "SW",
		"Southwest" => "SW"
	);
	
	$dirs_rev = array(
		"E"			=> "East",
		"N"			=> "North",
		"NE"		=> "Northeast",
		"NW"		=> "Northwest",
		"S"			=> "South",
		"SE"		=> "Southeast",
		"SW"		=> "Southwest",
		"W"			=> "West"
	);
	
	// Street types first, e.g. "Highway xx", "Road xx", "Avendia xxx"
	$firsts = array(
		"Avenue"	=> "Avenue",
		"Avenida"	=> "Avenida",
		"Avendia"	=> "Avenida",		// common mis-spelling
		"Bypass"	=> "Bypass",
		"Byp"		=> "Bypass",
		"Calle"		=> "Calle",			// street
		"Carretera"	=> "Carretera",
		"Camino"	=> "Camino",	
		"County"	=> "County",
		"Hwy"		=> "Highway",		// This one could cause problems with an abbr
		"Highway"	=> "Highway",
		"Lane"		=> "Lane",
		"Road"		=> "Road",
		"Route"		=> "Route",
		"State"		=> "State",
		"Street"	=> "Street",
		"US"		=> "US",
		"Us"		=> "US"
	);
	
	// Following prevents run-on of elements separated by a comma or period without
	// a following space.  Technically, these should be flagged for clients to
	// clean up, but there are just too many of them and they probably would
	// not make the effort, anyway.
	
	$addr = str_replace(",", " , ", $addr);			
	$addr = str_replace(".", " ", $addr);			
	$addr = str_replace("#", " # ", $addr);		// To assure separation of unit		
	while(strpos($addr, "  ") !== false) {
		$addr = str_replace("  ", " ", $addr);
	}
		
	// Don't accept PO Boxes.
	$bad = false;
	$tst = strtoupper($addr);
	if (substr($tst, 0, 3) == "PO ") 		$bad = true;
	if (substr($tst, 0, 3) == "POB") 		$bad = true;
	if (substr($tst, 0, 4) == "P.O.")		$bad = true;
	if (substr($tst, 0, 5) == "P. O.")		$bad = true;
	if (substr($tst, 0, 4) == "BOX ") 		$bad = true;
	if (substr($tst, 0, 7) == "CALLER ")	$bad = true;
	if (substr($tst, 0, 7) == "DRAWER ")	$bad = true;
	if ($bad) return "PO Boxes are not allowed.";

	// remove any parenthetical info	
	$b = strpos($addr, "(");
	if ($b !== false) $addr = trim(substr($addr, 0, $b));

	// Test for special items to reject.
	$tst = strtolower($addr);
	$txt = '';
	if (strpos($tst, "unknown") !== false) 											return "Unknown address.";
	if (strpos($tst, "sub assn") !== false || strpos($tst, "sub-assn") !== false) 	return "Not a home/unit.";
	if (strpos($tst, "combined") !== false && strpos($tst, "lot") !== false) 		return "Not a valid lot.";
	if (substr($tst, 0, 6) == "joined") {
		if (strpos($tst, "lot") !== false) {
			return "Not a valid lot.";
		} else {
			return "Not a home/unit.";
		}
	}
	if (substr($tst, 0, 3) == "c/o") return "c/o addresses are not allowed.";

	$a = explode(' ', $addr);				// holds the values of the components
	$cnt = count($a);						// number of address elements
	$e = array();							// holds the element types

	if ($cnt < 3) return "Insufficient address.";

	foreach($a as $v) {
		$e[] = '';
	}
	for ($x=0; $x < count($a); $x++) {
		$v = $a[$x];
		if (is_numeric($v)) {
			$e[$x] = "number";
		} else {
			// see if there is a match to one of the arrays
			if (array_key_exists(strtoupper($v), $dirs)) {
				$a[$x] = $dirs[strtoupper($v)];
				$e[$x] = "dir";
			} elseif (array_key_exists(IC($v), $abbrs)) {
				$a[$x] = $abbrs[IC($v)];
				$e[$x] = "abbr";
// firsts are tested after house number is isolated.
//			} elseif (array_key_exists(IC($v), $firsts)) {
//				// Don't change street types, yet.
//				$e[$x] = "first";
			} elseif (array_key_exists(IC($v), $apts)) {
				$a[$x] = $apts[IC($v)];
				$e[$x] = "apt";
			} elseif (ctype_alpha($v)) {
				$e[$x] = "alpha";
			} else {
				$e[$x] = "mixed";
			}
		}
	} // end of for

	// Determine/Fix/Verify house number.
	$first = $e[0];
	$next = $e[1];
	$last = $e[$cnt-1];
	$before = $e[$cnt-2];

	// Note: Unsetting an element does not automatically renumber the indexes.
	// Use PackArray() to renumber.

	if ($first == "mixed") {
		if (MidWestern($a[0])) {
			// tests for mid-western house number
			// 12N34S Country Rd
			$a[0] = strtoupper($a[0]);
			$e[0] = "number";
		}
	}

	if ($first == "number") {
		// 123 N Main St & 123 N Main St 201
		// see if next is number
		if ($next == "number") {
			// may be unit - 231 512 Main St
			// if no unit, make first part unit
			if ($last == "abbr" || $last == "dir") {
				// no unit - create
				$e[] = "apt";
				$a[] = "";
				$a[] = $a[0];
				$e[] = "unit";
				unset($a[0], $e[0]);
				$a = PackArray($a);
				$e = PackArray($e);

				// retest
				if ($e[1] == "number") {
					$a[] = $a[0];
					$e[] = "unit";
					unset($a[0], $e[0]);
					$a = PackArray($a);
					$e = PackArray($e);
				}
			} else {
				return "Invalid street number.";
			}
		}

	} elseif ($first == "apt") {
		// Apt 23, 205 N Main St, #2A 205 Main St
		if ($e[2] == "apt") {
			// normally, comma between apt and street number.
			$tst = $e[3];
		} else {
			$tst = $e[2];
		}
		if ($tst == "number") {
			$a[] = $a[0];
			$a[] = $a[1];
			$e[] = "apt";
			$e[] = "unit";
			unset($a[0], $a[1], $e[0], $e[1]);
			$a = PackArray($a);
			$e = PackArray($e);

			// check for second apt indicator
			// Suite 10, 123 Main
			if ($e[0] == "apt") {
				// remove
				unset($a[0], $e[0]);
				$a = PackArray($a);
				$e = PackArray($e);
			}

			// retest
			if ($e[1] == "number") {
				// there's another element to the unit.
				$a[] = $a[0];
				$e[] = "unit";
				unset($a[0], $e[0]);
				$a = PackArray($a);
				$e = PackArray($e);
			}

			if ($e[0] != "number") return "Invalid address format.";
		} else {
			return "Invalid address format.";
		}

	} else {
		// not number, not apt indicator, not mid-western
		// 32A 1015 Smith Rd, A 201 N Main, A-235 2020 E Ave S, etc.
		if ($e[1] == "number") {
			// test for existing unit. If not there, add as unit.
			if ($last == "dir" || $last == "abbr" || $last == "first") {
				// move first element to end.
				$a[] = $a[0];
				$e[] = "unit";
				unset($a[0], $e[0]);
				$a = PackArray($a);
				$e = PackArray($e);
			} else {
				// unit already there
				return "Invalid address format.";
			}

		} else {
			// street & apt are combined or house was run into street
			// 123A Main St, A-123 Main St, 123Main St
			$val = $a[0];
			$num_part='';
			$let_part='';
			if (is_numeric(substr($val,0,1))) $tst = "number";
			else $tst = "alpha";

			// search for embedded dash
			$pos = strpos($val, "-");
			if ($pos === false) {
				// 235A Main, 235N Main, A235 Main, 
				// no dash - find split between numbers and letters
				for ($x=0; $x < strlen($val);  $x++) {
					if (is_numeric(substr($val, $x, 1)) && $tst == "alpha") {
						// A32
						$num_part = substr($val, $x);
						$let_part = substr($val, 0, $x);
						break;
					} elseif (!is_numeric(substr($val, $x, 1)) && $tst == "number") {
						// 32A
						$let_part = substr($val, $x);
						$num_part = substr($val, 0, $x);
						break;
					}
				}
				
			} else {
				// split at dash
				// if both parts are numeric, first part will be house number
				$part1 = substr($a[0],0,$pos);
				$part2 = substr($a[0],$pos+1);
				if (is_numeric($part1) && is_numeric($part2)) {
					$num_part = $part1;
					$let_part = $part2;
				} elseif (is_numeric($part1)) {
					$num_part = $part1;
					$let_part = $part2;
				} elseif (is_numeric($part2)) {
					$let_part = substr($a[0],0,$pos);
					$num_part = substr($a[0],$pos+1);
				} else {
					return "Invalid street number.";
				}
			}

			if (strlen($num_part) == 0) return "Missing street number.";
			if (!is_numeric($num_part)) return "Invalid street number.";

			// determine if isolated text is unit or part of street name.
			// 123Main, 123N Main
			// for run-on, $tst (set above) must be "number"
			$add = '';
			if ($tst == "number") {
				// second component could be directional, part of street, or unit.
				if (array_key_exists(strtoupper($let_part), $dirs)) {
					// 123N Main
					$add = "dir";
				} elseif (ctype_alpha($let_part) && strlen($let_part) > 1) {
					$add = "alpha";
				} elseif ($e[count($e)-1] == "dir" || $e[count($e)-1] == "abbr" ) {
					// no apt present. Add.
					$add = "unit";
				} else {
					return "Invalid street number.";
				}
			} else {
				// first component was not numeric. it must be a unit.
				if ($e[count($e)-1] == "dir" || $e[count($e)-1] == "abbr") {
					$add = "unit";
				} else {
					return "Invalid street number.";
				}
			}

			$a[0] = $num_part;
			$e[0] = "number";
			if ($add == "unit") {
				// add as unit
				$a[] = $let_part;
				$e[] = "unit";
			} else {
				// add as second component
				for($x=count($a); $x>0; $x--) {
					$a[$x] = $a[$x-1];
					$e[$x] = $e[$x-1];
				}
				$a[1] = $let_part;
				$e[1] = $add;
			}
		} // end of combined house/unit or run-on with street.
	} // end of tests on 1st element

	// check for decimal point in first element.  If found now, it is "1.03 acres"
	// or similar and should be dropped.
	if (strpos($a[0], ".") !== false) return "Decimal in house number.";
			
	// HOUSE NUMBER IS NOW IN a[0].

	// test for "st" (St John) in street name. If found, change value to "Saint" and change flag.
	// should be in [1] (if no dir) or [2] (with dir)
	// if not fixed, it will be converted to "Street", below.

	if ($e[1] == "dir") $x = 2;
	else $x = 1;
	if ($a[$x] == "St" && $e[$x+1] = "alpha") {
		$a[$x] = "Saint";
		$e[$x] = "alpha";
	}

	// Test word(s) against states & $firsts list . State/US may or
	//	may not be there. If first one is state, flag as "first".
	// Next, check following ones against $firsts until not found 
	//	there. As the last first will be followed by another word,
	//	flag the next word as a "first". 
	// Road 5, N US Highway 52, N State Route 10, Caminino Verde,
	//	NC Hwy 268, NC State Hwy 268

	if (strlen($a[$x]) == 2 && array_key_exists(strtoupper($a[$x]), $states)) {
		// it's a state
		$a[$x] = strtoupper($a[$x]);
		$e[$x] = "first";
		$x++;
		if ($a[$x] == "State") {
			// NC State Hwy 268
			// remove that element -> NC Hwy 268
			unset($a[$x], $e[$x]);
			$a = PackArray($a);
			$e = PackArray($e);
		}
	}

	$found = false;
	for($i = $x; $i < count($e); $i++) {
		if (!array_key_exists(IC($a[$i]), $firsts)) {
			break;
		} else {
			$a[$i] = $firsts[IC($a[$i])];
			$e[$i] = "first";
			$found = true;
		}
	}
	
	if ($found && $e[$i] != "dir" && $e[$i] != "apt") $e[$i] = "first";

	// scan backwards for directional immediately before street abbr
	// if found, change directional to spelled out word.
	// 123 S St -> 123 South St
	
	// find last abbr or first
	for ($i = count($e)-1; $i > 1; $i--) {
		if ($e[$i] == "abbr" || $e[$i] == "first") {
			// back up from there to see if street name components needs updating.
			for ($x=$i-1; $x>0; $x--) {
				if ($x > 1 && $e[$x] == "dir" && array_key_exists($a[$x], $dirs_rev)) {
					$e[$x] = "alpha";
					$a[$x] = $dirs_rev[strtoupper($a[$x])];

				} elseif ( array_key_exists(IC($a[$x]), $abbrs_rev)) {
					$e[$x] = "alpha";
					$a[$x] = $abbrs_rev[IC($a[$x])];
				}
			} // end of loop backwards through address elements
		} // end of abbr or first found
	} // end of find last abbr or first for

	// UNIT CHECKS

	if (count($e) > 3) {
		// force anything past specific indicators to be a unit.
		for ($x=count($e)-1; $x > 1; $x--) {
			if($e[$x] == "apt" || $e[$x] == "dir" || $e[$x] == "first" || $e[$x] == "abbr") {
				if ($x < count($e)-1) {
					$found = false;
					for ($i=$x+1; $i<count($e); $i++) {
						if ($e[$i] != "unit") {
							$e[$i] = "unit";
							$found = true;
						}
					}
				}
				break;
			}
		}
	} // end of at least 4 elements

	// at least one element must contain either abbr or first.
	$found = false;
	for ($x=count($e)-1; $x > 1; $x--) {
		if ($e[$x] == 'abbr' || $e[$x] == 'first') {
			$found = true;
			break;
		}
	}
	
	if (!$found) {
		return "Missing/Invalid street type.";
	}

	// scan e and set corresponding a to proper value
	for ($i=0; $i < count($e); $i++) {
		$tst = $e[$i];
		if ($tst == "dir" || $tst == "unit" || $tst == "number") {
			$a[$i] = strtoupper($a[$i]);
		} elseif ($tst == "first") {
			// don't change
		} else {
			$a[$i] = ucwords(strtolower($a[$i]));
		}
	} // end of for
		
	// Build & load address components.
	
	// house number
	$number = strtoupper($a[0]);
	
	// street name
	$street = '';
	for ($i = 1; $i <= count($e)-1; $i++) {
		if ($e[$i] == "apt" || $e[$i] == "unit") break;
		$str = $a[$i];
		// Test for blank
		if (strlen($str) == 0) {
			// don't do anything
		} else {
			// Check for exceptions.
			
			// Scottish - Mc and Mac
			if ($str == "Mc" || $str == "Mac") {
				// only thing in field. Combine.
				$a[$i] .= $a[$i+1];
				$a[$i+1] = '';
				$e[$i+1] = 'bad';

			} elseif  (substr($str, 0, 2) == "Mc") { 
				// UC for first letter after Mc
				$str = "Mc" . ucfirst(substr($str, 2));	
			} elseif (substr($str, 0, 3) == "Mac") {
				// UC for first letter after Mac						
				$str = "Mac" . ucfirst(substr($str,3));
			
			// Irish - O'
			} elseif (($str == "O" || $str == "O'") && $e[$i] != "unit") {
				// combine 2 cells
				if ($str == "O") $str .= "'";
				$a[$i] .= $a[$i+1];
				$a[$i+1] = '';
				$e[$i+1] = 'bad';

			} elseif (substr($str, 0, 2) == "O'") {
				// fix case
				$str = "O'" . ucfirst(substr($str, 2));
				
			// Spanish
			} elseif ($str == "Dela") {
				if ($i == 1) $str = "De la";
				else $str = "de la";
				
			} elseif (($str == "De" || $str == "Del") && $i != 1) {
				$str = strtolower($str);
			
			// "La" can be Spanish or French. If preceeded by "de" or followed by a
			//	word that ends in "a", it's Spanish. Otherwise, it's French and
			//	should be combined with following word.
			} elseif ($str == "La") {
				if ($a[$i]-1 == "De" || $a[$i]-1 == "de") {
					$str = "la";
				} elseif (count($a)-1 < $i) {
					// there is a following word
					$tst = substr($str, strlen($str) -1, 1);
					if ($tst = "a") {
						// Spanish - Leave as-is
						if ($i > 1) $str = "la";
					} else {
						// combine with next word
						if ($i < 1) $a[$i] = "la";
						$a[$i] .= $a[$i+1];
						$a[$i+1] = '';
						$e[$i+1] = 'bad';
					}
				}

			// French
			} elseif ($str == "Le") {
				// combine
				if ($i > 1) $str = "le";
				$a[$i] .= $a[$i+1];
				$a[$i+1] = '';
				$e[$i+1] = 'bad';
					
			// 'a', 'of', or 'the' not at beginning
			} elseif ($i != 1 && ($str == "A" || $str == "Of" || $str == "The")) {
				$str = strtolower($str) . " ";
				
			// Special for "North" or "South" preceeding "Carolina" or "Dakota"
			//	and for "West" preceeding "Virginia" and for "East" preceeding 
			//  Carolina. (For ECU.)
			// This would be particularly true if street was preceeded or followed
			//	by another directional, but no harm will occur if directional is
			//	changed to text when it's really a directional.
			
			} elseif ($e[$i] == 'dir' && $i < count($e)-2 && $e[$i+1] == 'alpha') {
				
				$dir = $a[$i];
				$nxt = strtolower($a[$i+1]);
				
				if ($dir == "N" && ($nxt == "carolina" || $nxt == "dakota")) {
					$str = "North";
					$e[$i] = "alpha";	
				} elseif ($dir == "E" && $nxt == "carolina") {
					$str = "East";
					$e[$i] = "alpha";	
				} elseif ($dir == "S" && ($nxt == "carolina" || $nxt == "dakota")) {
					$str = "South";
					$e[$i] = "alpha";	
				} elseif ($dir == "W" && $nxt == "virginia") {
					$str = "West";
					$e[$i] = "alpha";	
				}
				
			} // end of special changes tests 
			
		} // end of element > ''.
			
		if ($i < count($e)-2 && $e[$i+1] == "bad") {
			unset($e[$i+1], $a[$i+1]);
			$a = PackArray($a);
			$e = PackArray($e);
		}
		
		$street .= ' ' . $str;
		
	} // end of street loop
	$home_street = trim($street);

	// unit  
	// find first apt. then combine everything after that into unit.
	
	$unit = '';
	for ($i=2; $i < count($e); $i++) {
		if ($e[$i] == "unit" || $e[$i] == "apt") $unit .= " " . $a[$i];
	}
	$unit = trim($unit);
	
	// CITY/STATE/ZIP	
	$city = '';
	$state = '';
	$zip = '';
	if (strlen($csz) > 0) {
		$csz = str_replace(",", " ", $csz);
		while(strpos($csz, "  ") !== false) {
			$csz = str_replace("  ", " ", $csz);
		}
		$c = explode(' ', $csz);

		$cnt = count($c);
		if ($cnt < 2) return "Insufficient C/S/Z.";
		
		// Last element should be zip. If not zip, it should be state. If neither, csz is bad.
		$tst = $c[$cnt-1];

		if (strlen($tst) == 4) {
			$before = $c[count($c)-2];
			if (strlen($before) == 5 && is_numeric($before) ) {
				// zip+4 with space between
				$tst = $before . '-' . $tst;
				$c[count($c)-2] = $tst;
				unset($c[count($c)-1]);
			}
		}
		if (strlen($tst) == 10 && strpos($tst, '-') !== false) {
			$z = explode("-", $tst); 
			if (is_numeric($z[0]) && is_numeric($z[1])) {
				// it's a zip+4
				$zip = $tst;
			}

		} elseif (strlen($tst) == 5 && is_numeric($tst)) {
			// 5-digit zip
			$zip = $tst;
		}
		if ($zip > '') {
			unset($c[count($c)-1]);
		}


		$tst = $c[count($c)-1];
		if (ctype_alpha($tst)) {
			if (strlen($tst) == 2) {
				// 2 letters, probably a state, but verify
				if (array_key_exists(strtoupper($tst), $states)) {
					// it's a state abbr
					$state = strtoupper($tst);
					unset($c[count($c)-1]);
				}
			} else {
				// Not an abbr. See if spelled out or bad abbr
				$val = strtoupper($tst);
				foreach($states as $i => $v) {
					if ($val == $v[0] || $val == $v[1]) {
						$state = $i;
						unset($c[count($c)-1]);
						break;
					}
				}

				if ($state == '' && count($c) > 2) {
					// not found. See if 2-word state
					$val = strtoupper($c[count($c)-2] . ' ' . $c[count($c)-1]);
					foreach($states as $s => $v) {
						if ($val == $v[0] || $val == $v[1]) {
							$state = $s;
							unset($c[count($c)-1]);
							unset($c[count($c)-1]);
							break;
						}
					}
				}
			}
		}
		// zip can be missing, but not state
		if (strlen($state) == 0) {
			// the last element did not contain a valid zip or state.
			return "Missing state.";
		}


		if (count($c) == 0) return "No city provided.";

		// remaining elements are city
		$city = implode(" ", $c);
		$city = ucwords(strtolower($city));
	} // end of c/s/z provided.

	if ($force_upper_case) {
		$street = strtoupper($street);
		$unit = strtoupper($unit);
		$city = strtoupper($city);
	}
	return array($number, $street, $unit, $city, $state, $zip);
//	return array($number, $street, $unit);

} // end of function

/*
$addr = "2023 NW 31st Ave 201";
$csz = "Mount Airy, N Carolina 27030";
echo "<br><br>" . $addr . "  " . $csz;
$a = ParseAddress($addr, $csz);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "32A Main St #123";
echo "<br><br>" . $addr;
$a = ParseAddress($addr);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "A-235 2020 E Ave S";
$csz = "Mt. Airy, North Carolina 27030-2365";
echo "<br><br>" . $addr . "  " . $csz;
$a = ParseAddress($addr, $csz);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "Suite 19, 2020 E Ave S";
$csz = "Greensboro, NC";
echo "<br><br>" . $addr . "  " . $csz;
$a = ParseAddress($addr, $csz);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "Apt 10 235 2020 E Ave S";
$csz = "Mount Airy 27030";
echo "<br><br>" . $addr . "  " . $csz;
$a = ParseAddress($addr, $csz);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "300 NC Hwy 268";
echo "<br><br>" . $addr;
$a = ParseAddress($addr);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "300 NC State Hwy 268";
echo "<br><br>" . $addr;
$a = ParseAddress($addr);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "300 US 52 302";
echo "<br><br>" . $addr;
$a = ParseAddress($addr);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;

$addr = "300 Hwy 268 #21";
echo "<br><br>" . $addr;
$a = ParseAddress($addr);
if (is_array($a)) echo '<br>' . print_r($a, true);
else echo '<br>' . $a;
*/
?>