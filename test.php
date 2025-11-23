<?php
require_once 'routeros_api.class.php';

$API = new RouterosAPI();
$API->debug = true; // IMPORTANT - we want to see reason

$ip = '102.209.236.102';
$username = 'apiuser';
$password = '123';


if ($API->connect($ip, $username, $password, )) {
    echo "✅ CONNECTED OK\n";
} else {
    echo "❌ FAILED TO CONNECT\n";
}
