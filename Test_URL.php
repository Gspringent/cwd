<?php
echo 'server root: ' . $_SERVER['DOCUMENT_ROOT'] . '<br>';
echo '<br>server name: ' . $_SERVER['SERVER_NAME'] . '<br>';

$siteroot2 = str_replace('\\', '\\\\', $_SERVER['DOCUMENT_ROOT']);
$siteroot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);

echo '<br>siteroot: ' . $siteroot . '<br>';
echo '<br>siteroot2: ' . $siteroot2 . '<br>';

$siteURL = "https://" . $_SERVER['SERVER_NAME'] . "/software/";
echo '<br>siteURL: ' . $siteURL . '<br>';
?>