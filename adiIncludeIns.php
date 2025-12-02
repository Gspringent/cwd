<?php

/*
	This routine is used to export the insurance data to a .csv file formatted for CMI.
	Only parameter is the cam_id, in case other clients find it useful.
	
	2017-03-22
		PHP 7 changes review by Bruce.
	2015-05-27
		Rearranged output fields for CMI.
		Added umbrella extends to D&O.
*/

function ExportInsurance($cam, $outfile) {
	if (!$cam > '') return "No client ID provided.";
	if (!is_numeric($cam)) return "Invalid client ID.";
	$conn2 = ConnectDB();
	$sql = 	'SELECT '
		.	'ca_clients_id, ca_alias, IF(user_last IS NULL, "", '
		.	'CONCAT(user_last, ", ", LEFT(user_first, 1), ".", IF(user_middle > "", CONCAT(user_middle, "."), ""))), '
		.	'ca_ins_prop, '
		.	'IF(ca_ins_prop = "Y" AND ca_ins_prop_expires IS NOT NULL, DATE_FORMAT(ca_ins_prop_expires, "%Y-%m-%d"), ""), '
		.	'IF(ca_ins_prop = "Y", IF(ca_ins_prop_replacement = "Y" OR ca_ins_prop_replacement = "G", "Y", "N"), "-"), '
		.	'IF(ca_ins_prop = "Y", IF(ca_ins_prop_limit = 999999999, "(repl)", IF(ca_ins_prop_limit > 0, FORMAT(ca_ins_prop_limit, 0), "")), "-"), '
		.	'IF(ca_ins_prop = "Y", IF(ca_ins_prop_ded > 0, FORMAT(ca_ins_prop_ded, 0), ""), "-"), '
		.	'IF(ca_ins_prop = "Y", IF(ca_ins_prop_premium > 0, FORMAT(ca_ins_prop_premium, 0), ""), "-"), '
		.	'IF(ca_ins_prop = "Y", IF(ca_ins_prop_fincge > 0, FORMAT(ca_ins_prop_fincge, 0), ""), "-"), '
		.	'IF(ca_ins_prop = "Y", ca_ins_prop_carrier, "-"), '
		.	'IF(ca_ins_liability = "Y", FORMAT(ca_ins_liability_limit, 0), "-"), ca_ins_earthquake, '
		.	'IF(ca_ins_earthquake = "Y", IF(ca_ins_earthquake_ded IS NULL, "??",'
		.	' CONCAT(FORMAT(ca_ins_earthquake_ded, 2), "%")), "-"), '
		.	'ca_ins_umbrella, '
		.	'IF(ca_ins_umbrella = "Y", IF(ca_ins_umbrella_limit > 0, FORMAT(ca_ins_umbrella_limit, 0), ""), "-"), '
		.	'IF(ca_ins_umbrella = "N", "-", IF(ca_ins_umbrella_extend IS NULL OR ca_ins_umbrella_extend = "", "??", IF(ca_ins_umbrella_extend = "A", "err", ca_ins_umbrella_extend))), '
		.	'ca_ins_fidelity, '
		.	'IF(ca_ins_fidelity = "Y", IF(ca_ins_fidelity_limit > 0, FORMAT(ca_ins_fidelity_limit, 0), ""), "-"), '
		.	'IF(ca_ins_fidelity = "Y", IF(ca_ins_fidelity_ded > 0, FORMAT(ca_ins_fidelity_ded, 0), ""), "-"), '		
		.	'IF(ca_ins_fidelity = "Y", IF(ca_ins_fidelity_premium > 0, FORMAT(ca_ins_fidelity_premium, 0), ""), "-"), '
		.	'IF(ca_ins_fidelity = "Y", ca_ins_fidelity_carrier, "-"), '
		.	'IF(ca_ins_fidelity = "Y", ca_ins_fidelity_cam_named, "-"), '
		.	'ca_ins_directors, '
		.	'IF(ca_ins_directors = "Y", FORMAT(ca_ins_directors_limit, 0), "-"), '
		.	'IF(ca_ins_directors = "Y", ca_ins_directors_cam_named, "-"), '
		.	'ca_ins_workers_comp, '
		.	'ca_ins_agency_contact, ca_ins_agency_phone, ca_ins_agency_fax, ca_ins_agency_email '
		.	'FROM ca7 '
		.	'INNER JOIN ca1 on ca7.ca_id = ca1.ca_id '
		.	'INNER JOIN users ON ca1.ca_manager = users.user_id '
		.	'WHERE ca1.ca_cam = ' . $cam
		.	' AND ca_active = "Y" '
		.	'ORDER BY ca_alias';
		
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		$err = "Query failed:&nbsp;&nbsp;" . mysqli_error($conn2) . '<br>' . $sql;
		mysqli_close($conn2);
		return $err;
	} else {
		
		// The query was successful.  Delete any old file.
		if (file_exists($outfile)) unlink($outfile);
		clearstatcache(true);
		
		$handle = fopen($outfile, "w");
		if (!$handle) {
			mysqli_free_result($qry);
			mysqli_close($conn2);
			return "Could not open output file.";
		}
		
		// headings row.
		fwrite($handle, 'ID,Association Name,Manager,Prop,Prop Expires,GRC,'
				.	'Prop Limit,Prop Ded,Prop Prem,Fin Cge,Property Carrier,CGL Limit,EQ,EQ Ded,Umb,'
				.	'Umb Limit,Umb D&O,Crime,Crime Limit,Crime Ded,Crime Prem,Crime Carrier,'
				.	'Crime CAM Named,D&O,D&O Limit,D&O CAM Named,Workers Comp,Insurance Agent,Telephone,Fax,Email'
				. 	chr(10));
				
		// data rows
		while ($row = mysqli_fetch_row($qry)) {
			fputcsv($handle, $row);
		}
		mysqli_close($conn2);
		
		// close the file
		fclose($handle);
		clearstatcache(true);

		return "success";
	}
}

?>
