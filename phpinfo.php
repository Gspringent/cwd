<?php // phpinfo.php
echo '<meta charset="utf-8" />';

// create a new cURL resource
$ch = curl_init ();

// set URL and other appropriate options
curl_setopt ($ch, CURLOPT_URL, "http://ipecho.net/plain");
curl_setopt ($ch, CURLOPT_HEADER, 0);
curl_setopt ($ch, CURLOPT_RETURNTRANSFER, true);

// grab URL and pass it to the browser
$ip = curl_exec ($ch);
echo "The public ip for this server is: $ip" . PHP_EOL;

// close cURL resource, and free up system resources
curl_close ($ch);

phpinfo();