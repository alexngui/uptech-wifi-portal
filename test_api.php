<?php
require_once 'routeros_api.class.php';

$API = new RouterosAPI();
$API->debug = true;
$API->port = 8728; // 👈 matches your RouterOS API port
$API->timeout = 5;

$host = '50.50.50.77';   // Your router IP
$username = 'admin';     // Your router username
$password = 'pass1234';  // Your router password

echo "<h2>🔍 Testing MikroTik API Connection</h2>";

if ($API->connect($host, $username, $password)) {
    echo "✅ Connected successfully to MikroTik Router<br>";

    $API->write('/system/identity/print');
    $READ = $API->read(false);
    $ARRAY = $API->parseResponse($READ);

    echo "<pre>";
    print_r($ARRAY);
    echo "</pre>";

    $API->disconnect();
    echo "<br>🔌 Disconnected successfully.";
} else {
    echo "<br>❌ Failed to connect to MikroTik Router<br>";
}
?>
