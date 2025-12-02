<?php

// Last modified 12/23/2021

include_once("adiInclude.php");
/* 

CreatePHP.php

(c) 2011 Winding Creek Design
	Mount Airy, NC  27030
	USA
bruce@springthorpe.org

You may use and freely distribute this web page provided that the above 
copyright notice and information remains included.

ADD YOUR INCLUDE FILE WITH "ConnectDB()" function here,
or otherwise assign $conn to the connection, below.

*/

$checked = '';
$err = '';
$msg = '';
$fldList = array();

if (isset($_POST['tblName'])) { $tblName 	= $_POST['tblName']; }
else							$tblName 	= '';
if (isset($_POST['fields'])){	$fields 	= 'checked'; 			$checked = 'Y'; }
else 							$fields 	= '';
if (isset($_POST['defaults'])){	$defaults 	= 'checked'; 			$checked = 'Y'; }
else 							$defaults 	= '';
if (isset($_POST['post'])) {	$post 		= 'checked'; 			$checked = 'Y'; }
else 							$post 		= '';
if (isset($_POST['insVal'])) { 	$insVal 	= 'checked'; 			$checked = 'Y'; }
else 							$insVal 	= '';
if (isset($_POST['insPost'])) {	$insPost 	= 'checked'; 			$checked = 'Y'; }
else 							$insPost 	= '';
if (isset($_POST['updVal'])) {	$updVal 	= 'checked'; 			$checked = 'Y'; }
else 							$updVal 	= '';
if (isset($_POST['updPost'])) {	$updPost 	= 'checked'; 			$checked = 'Y'; }
else 							$updPost 	= '';
if (isset($_POST['inputs'])) {	$inputs 	= 'checked'; 			$checked = 'Y'; }
else 							$inputs 	= '';
if (isset($_POST['hide'])) {	$hide		= 'checked';			$checked = 'Y'; }
else							$hide		= '';
if (isset($_POST['tabled']))	$tabled		= 'checked';
else							$tabled		= '';
if (isset($_POST['names']))		$names		= 'checked';
else							$names		= '';

// Replace with your connection information.
// *****************
$conn = ConnectDB();
// *****************

if (isset($_POST['cmdSubmit'])) {
	if ($tblName == '') 	$err = 'Table name is required.';
	elseif ($checked == '') $err = 'You much check one of the options.';
	else {
		
		$sql = "SHOW FULL COLUMNS FROM `" . $tblName . "`";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = mysqli_error($conn) . "<br>  SQL:&nbsp;&nbsp;" . $sql;
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "No columns were returned for table '" . $tblName . "'.";
		} else {
			while ($rec = mysqli_fetch_assoc($qry)) {
				extract($rec);
				$row[$Field] = $rec;
			}
			mysqli_free_result($qry);
			
			// Get index names of first and last elements.
			reset($row);
			$first = key($row);
			end($row);
			$last = key($row);
			reset($row);
			$num = count($row);
		}
	}
}
			
mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Pragma" content="no-cache">

<title>Create PHP Code</title>
<script type="text/javascript" src="adiInclude.js"></script>
<script type="text/javascript">

function ChangedHTML()
{
	if (document.getElementById("inputs").checked == true) {
		document.getElementById("tabled").disabled = false;
	} else {
		document.getElementById("tabled").checked = false;
		document.getElementById("names").checked = false;
		document.getElementById("tabled").disabled = "disabled";
		document.getElementById("names").disabled = "disabled";
	}
}

function ChangedTabled()
{
	if (document.getElementById("tabled").checked == true) {
		document.getElementById("names").disabled = false;
		
	} else {
		document.getElementById("names").checked = false;
		document.getElementById("names").disabled = "disabled";
	}
}

</script>

</head>

<body>
<div class="container">
<form name="CreatePHP" action="CreatePHP.php" method="post">
<h2>Create PHP Code for MySQL Tables</h2>

<table style="border-style:none">
	<tr>
    	<td colspan="2">Table Name:&nbsp;</td>
        <td style="width:100">
        	<select name="tblName" id="tblName">
				<option value=""<?php if ($tblName == '') echo ' selected';?>>(Select)</option>
            <?php
				$sql = "SHOW TABLES";
				$conn = ConnectDB();
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = mysqli_error();
					mysqli_close($conn);
					$err = "Could not get list of tables in database.<br>" . $err . "<br>SQL:&nbsp;" . $sql;
					die($err);
				} else {
					while ($items = mysqli_fetch_row($qry)) {
						echo '<option value="' . $items[0] . '" ';
						if ($items[0] == $tblName) echo 'selected="selected" ';
						echo '>' . $items[0] . "</option>";
					}
					mysqli_close($conn);
				} ?>
			</select>
        </td>
    </tr>


<tr><td colspan="2">Field List:&nbsp;</td><td><input type="checkbox" name="fields" id="fields" <?php echo $fields;?> /></td></tr>
<tr><td colspan="2">Initialize Fields:&nbsp;</td><td><input type="checkbox" name="defaults" id="defaults" <?php echo $defaults;?> /></td></tr>
<tr><td colspan="2">Values from POST:&nbsp;</td><td><input type="checkbox" name="post" id="post" <?php echo $post;?> /></td></tr>
<tr><td colspan="2">Insert from Values:&nbsp;</td><td><input type="checkbox" name="insVal" id="insVal" <?php echo $insVal;?> /></td></tr>
<tr><td colspan="2">Insert from POST:&nbsp;</td><td><input type="checkbox" name="insPost" id="insPost" <?php echo $insPost;?>/></td></tr>
<tr><td colspan="2">Update from Values:&nbsp;</td><td><input type="checkbox" name="updVal" id="updVal" <?php echo $updVal;?> /></td></tr>
<tr><td colspan="2">Update from POST:&nbsp;</td><td><input type="checkbox" name="updPost" id="updPost" <?php echo $updPost;?>/></td></tr>
<tr>
<td colspan="2">All Hidden Fields:&nbsp;</td><td><input type="checkbox" name="hide" id="hide" <?php echo $hide;?>  /></td>
</tr>

<tr>
  <td colspan="2">HTML Controls:&nbsp;</td><td><input type="checkbox" name="inputs" id="inputs" <?php echo $inputs;?> onclick="ChangedHTML()" /></td></tr>

<tr>
	<td>&nbsp;&nbsp;</td>
    <td>Inside Table:&nbsp;</td>
    <td><input type="checkbox" name="tabled" id="tabled" <?php 
		if ($inputs == '') echo "disabled"; else echo $tabled;?> onclick="ChangedTabled()" />
    </td>
</tr>

<tr><td>&nbsp;&nbsp;</td><td>Include Description:&nbsp;</td><td><input type="checkbox" name="names" id="names" <?php if ($inputs == '' || $tabled == '') echo "disabled"; else echo $names;?> /></td>
</tr>

<tr><td height="40" colspan="3" align="center"><input type="submit" name="cmdSubmit" id="cmdSubmit" value="Create Code" /></td></tr>
</table>

<?php
if ($err > '') { 
	$err = '<p><font color="#FF0000"><' . $err . '</font></p>';
	die($err);
} ?>


<?php
if ($msg > '') {  ?>
	<p style="color:#FF0000"><?php echo $msg;?></p>
<?php
}

if (isset($_POST['cmdSubmit']) && $checked > '' && $err == '') {
	if (isset($_POST['fields'])) {
		echo 'FIELD LIST<br><br>"';
		reset($row);
		echo '<textarea name="flds" id="flds" rows="' . number_format($num + 1) . '" cols="100" onClick="this.focus(); this.select();" >';
		foreach ($row as $key => $value) {
			echo $key . "\n";
		}
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['defaults'])) {
		echo "INITIALIZE FIELDS<br><br>";
		reset($row);
		echo '<textarea name="output" rows="' . number_format($num + 1) . '" cols="100" onClick="this.focus(); this.select();" >';
		foreach ($row as $key => $value) {
			echo "$" . $key . ' = ""' . ";" . "\n";
		}
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['post'])) {
		echo "VALUES FROM POST<br><br>";
		reset($row);
		echo '<textarea name="output" rows="' . number_format($num + 1) . '" cols="100" onClick="this.focus(); this.select();" >';
		foreach ($row as $key => $value) {
			echo "$" . $key . " = " . "$" . "_" . "POST" . "['" . $key . "'];" . "\n";
		}
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['insVal'])) {
		echo "INSERT FROM VALUES<br><br>";
		echo '<textarea name="output" rows="' . number_format($num + 15) . '" cols="100" onClick="this.focus(); this.select();" >';
		echo "$" . "sql = 'INSERT INTO `" . $tblName . "` ( ";

		foreach ($row as $key => $value) {
			if ($key == $last) echo $key . " ) '" . "\n";
			else echo $key . ", ";
		}
		echo "  . 'VALUES ( '" . "\n";
		foreach ($row as $key => $value) {
			if ($key == $last)
				echo "  . '" . '"' . "' . $" . $key . " . '" . '" )' . "';" . "\n";
			else
				echo "  . '" . '"' . "' . $" . $key . " . '" . '", ' . "'" . "\n";
		}
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['insPost'])) {
		echo "INSERT FROM POST<br><br>";
		echo '<textarea name="output" rows="' . number_format($num + 15) . '" cols="100" onClick="this.focus(); this.select();" >';
		echo "$" . "sql = 'INSERT INTO `" . $tblName . "` ( ";

		foreach ($row as $key => $value) {
			if ($key == $last) echo $key . " ) '" . "\n";
			else echo $key . ", ";
		}
		echo "  . 'VALUES ( '" . "\n";
		foreach ($row as $key => $value) {
			if ($key == $last)
				echo "  . '" . '"' . "' . $" . "_POST['" . $key . "'] . '" . '"' . " )';" . "\n";
			else
				echo "  . '" . '"' . "' . $" . "_POST['" . $key . "'] . '" . '", ' . "'" . "\n";
		}
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['updVal'])) {
		echo "UPDATE FROM VALUES<br><br>";
		
		echo '<textarea name="output" rows="' . number_format($num + 5) . '" cols="100" onClick="this.focus(); this.select();" >';
		
		echo "$" . "sql = 'UPDATE `" . $tblName . "` SET '" . "\n";
		 
		foreach ($row as $key => $value) {
			if ($key == $last)
				echo "  . '" . $key . " = " . '"' . "' . " . "$" . $key . " . '" . '" ' . "'" . "\n";
			else
				echo "  . '" . $key . " = " . '"' . "' . " . "$" . $key . " . '" . '", ' . "'" . "\n";
		}
		echo "  . 'WHERE x = y';";
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['updPost'])) {
		echo "UPDATE FROM POST<br><br>";
		echo '<textarea name="output" rows="' . number_format($num + 5) . '" cols="100" onClick="this.focus(); this.select();" >';
		
		echo "$" . "sql = 'UPDATE `" . $tblName . "` SET '" . "\n";
		 
		foreach ($row as $key => $value) {
			if ($key == $last)
				echo "  . '" . $key . " = " . '"' . "' . " . "$" .  "_POST" . "['" . $key . "']) . '" . '"' . "'" . "\n";
			else
				echo "  . '" . $key . " = " . '"' . "' . " . "$" . "_POST" . "['" . $key . "']) . '" . '", ' . "'" . "\n";
		}
		echo "  . 'WHERE x = y';";
		echo '</textarea><br><br>';
	}
	
	if (isset($_POST['hide'])) {
		echo "HIDDEN FIELDS<br><br>";
		echo '<textarea name="output" rows="' . number_format($num + 5) 
			. '" cols="100" onClick="this.focus(); this.select();" >';
		foreach ($row as $key => $value) {
			echo '<input type="hidden" name="' . $key . '" id="' . $key	. '" '
				.'value="<?php echo $' . $key . ';?> />' . "\n"; 
		}
		echo '</textarea><br><br>';
		
	}
	
	if (isset($_POST['inputs'])) {
		echo "HTML CONTROLS";
		if (isset($_POST['tabled'])) echo ' IN TABLE';
		echo "<br><br>";
		echo '<textarea name="output" rows="' . number_format($num + 5) . '" cols="120" onClick="this.focus(); this.select();" >';
		
		$conn2 = ConnectDB();	
		$sql2 = 'SHOW FULL COLUMNS FROM ' . $tblName;
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			$txt = mysqli_error($conn2);
			mysqli_close($conn2);
			$txt = "Error retrieving full columns for table '" . $tblName . "'.<br>" 
			. "Please contact tech support with this message:<br>&nbsp;&nbsp;" 
			. $txt . '<br>' . $sql2;
			die($txt);
		}
		
		if (isset($_POST['tabled'])) echo "<table> \n";
		while ($row2 = mysqli_fetch_assoc($qry2)) {
			extract($row2);
			if (isset($_POST['tabled'])) {
				echo "    <tr>\n";
				echo "        <td>";
				if (isset($_POST['names'])) {
					echo "&nbsp;</td>\n";
					echo '        <td colspan="2">' . $Comment . "</td>\n";
					echo "        <td>";
				}
			}
			// First, check for "select" in the description.  If found, make field a select box.
			if (strpos($Comment, "select") !== false || strpos($Comment, "Select") !== false) {
				echo "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo '<select name="' . $Field . '" id="' . $Field . '">' . "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo "</select>\n";
				if (isset($_POST['tabled'])) echo "        </td>\n";
			
			// Next, see if it is a blob field.
			// NOTE!! "textarea" is spelled "txtarea" in output!!
			} elseif (strpos($Type, "blob") !== false) {
				echo '<txtarea name="' . $Field . '" id="' . $Field . '" rows="2" cols="50">';
				echo "<?php echo $" . $Field . ";?></txtarea>";
				if (isset($_POST['tabled'])) echo "        <td>\n    </tr>\n";
				else echo "\n";
				
			// If one-character flag make option buttons.
			} elseif ($Type == "varchar(1)") {
				echo "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo '<input type="radio" name="' . $Field . '" id="' . $Field 
					. '" value="Y" onclick="Changed()" <?php if ($' . $Field . ' == "Y") echo "checked ";?>/>Yes&nbsp;&nbsp;';
				echo "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo '<input type="radio" name="' . $Field . '" id="' . $Field 
					. '" value="N" onclick="Changed()" <?php if ($' . $Field . ' == "N") echo "checked ";?>/>No&nbsp;&nbsp;';
				echo "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo '<input type="radio" name="' . $Field . '" id="' . $Field 
					. '" value="U" onclick="Changed()" <?php if ($' . $Field . ' == "U") echo "checked ";?>/>Unknown&nbsp;&nbsp;';
				echo "\n";
				if (isset($_POST['tabled'])) echo "             ";
				echo '<input type="radio" name="' . $Field . '" id="' . $Field 
					. '" value="A" onclick="Changed()" <?php if ($' . $Field . ' == "A") echo "checked ";?>/>(n/a)' . "\n";
				if (isset($_POST['tabled'])) {
					echo "        </td>\n";
					echo "    </tr>\n";
				} else echo "\n";
				
			// For varchar & text, make text box correct size.  
			} elseif (substr($Type, 0, 7) == "varchar" || substr($Type, 0, 4) == "text") {
				$txt = substr($Type, 8);
				$txt = substr($txt, 0, strlen($txt) - 1);
				$txt = trim($txt);
				$num = intval($txt);
				echo '<input type="text" name="' . $Field . '" id="' . $Field . '" '; 
				if ($num < 10) 		echo 'size="4" ';
				elseif ($num < 32) 	echo 'size="10" ';
				elseif ($num < 128) echo 'size="25" ';
				else				echo 'size="50" ';
				echo 'value="<?php echo $' . $Field . ';?>" />';
				if (isset($_POST['tabled'])) echo "</td>\n    </tr>\n";
				else echo "\n";
				
			// Dates and times need testing and formatting.
			} elseif (strpos($Type, "date") !== false || strpos($Type, "time") !== false) {
				echo '<input type="text" name="' . $Field . '" id="' . $Field . '" ';
				echo 'value="<?php if ($' . $Field . " > '') echo date('Y-m-d H:i:s', strtotime($" . $Field . '));';
				echo " else echo '';?>" . '" />'; 
				if (isset($_POST['tabled'])) echo "</td>\n    </tr>\n";
				else echo "\n";
				
			// Integer of some kind.  Make standard box with formatted number.
			} elseif (strpos($Type, "int") !== false) {
				echo '<input type="text" name="' . $Field . '" id="' . $Field . '" size="4" ';
				echo 'value="<?php echo number_format($' . $Field . ');?>" />';
				if (isset($_POST['tabled'])) echo "</td>\n    </tr>\n";
				else echo "\n";
			
			// Double integer.  Assume 2 decimal places.
			} elseif (substr($Type, 0, 6) == "double") {
				echo '<input type="text" name="' . $Field . '" id="' . $Field . '" size="4" ';
				echo 'value="<?php echo number_format($' . $Field . ', 2);?>" />';
				if (isset($_POST['tabled'])) echo "</td>\n    </tr>\n";
				else echo "\n";
			
			// Default to regular text field with nothing special.
			} else {
				echo '<input type="text" name"' . $Field . '" id="' . $Field . '" value="<?php echo $' . $Field . ';?>" />';
				if (isset($_POST['tabled'])) echo "</td>\n    </tr>\n";
				else echo "\n";
			}	
		}
		mysqli_close($conn2);
		if (isset($_POST['tabled'])) echo "</table>\n";
	}
	echo '</textarea><br><br><b>NOTE!! Tags for textareas above appear as "txtarea".  Correct after copying.<b>';
}

session_write_close();
?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>