<?php 	// Do NOT close the PHP session until the very last statement!

/*
	2017-07-30
		Added SessionSet(). No links, so SID and window.replace don't apply.
	2017-05-16
		Modified for new paths/files from DHTMLX.
*/

require("adiInclude.php");
SessionSet(false, "adiGridConnector");

require("DHTMLX/connector-php-master/codebase/grid_connector.php");

function ConnectPDO() 
{
	global $siteroot, $err;
	if (!isset($err)) $err = '';

	// Hard code host, user & pwd.
	$dbid = 'cwd';
	$hostname = '127.0.0.1';
	$username= 'remote';
	$password= 'wild&wooly';
	
	/* Connect to a MySQL database using driver invocation */
	$dsn = 'mysql:dbname=' . $dbid . ';host=' . $hostname;
	$user = $username;
	//$password = 'dbpass';
	
	try {
	    $dbc = new PDO($dsn, $user, $password);
	} catch (PDOException $e) {
	    die('Connection failed: ' . $e->getMessage());
	}
	return $dbc;
}


// Validate
if (!$_SESSION['gridSQL'] > '') 		die('SQL for grid is not defined.');
if (!$_SESSION['gridFields'] > '') 		die('No fields defined for grid.');
if (!$_SESSION['gridTable'] > '') 		die('No table defined for grid update.');
if (!$_SESSION['gridIndex'] > '') 		die('No index defined for grid update.');
if (!$_SESSION['gridUpdate'] > '')		die('No update fields defined for grid.');

// Connect
$res = ConnectPDO();

// Instaniate
$gridConn = new GridConnector($res);

// Manage special displays

function FormatForGrid($row) {
	$ca = $row->get_value("ca_id");
	$row->set_value("link", '<a href="javascript: GoTo7(' . $ca . ')">Details</a>');
}

$gridConn->event->attach("beforeRender", "FormatForGrid");
	
// For error logging.
//	$gridConn->enable_log($siteroot . "/software/dhtmlxGrid.log", true);

if ($gridConn->is_select_mode()) { 
	// code for display.
	$gridConn->render_sql($_SESSION['gridSQL'], $_SESSION['gridIndex'], $_SESSION['gridFields']);
	
} else {
	//code for other operations - i.e. update/insert/delete
//	$gridConn->render_table($_SESSION['gridTable'], $_SESSION['gridIndex'], $_SESSION['gridUpdate']);
	$gridConn->sql->attach("Update", $_SESSION['gridUpdate']);
	$gridConn->render_table($_SESSION['gridTable'], $_SESSION['gridIndex'], $_SESSION['gridFields']);
	
}

//$res = null;

session_write_close();

?>