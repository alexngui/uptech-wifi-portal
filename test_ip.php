<?php
echo "Remote Addr: " . $_SERVER['REMOTE_ADDR'] . "<br>";
echo "CF-Connecting-IP: " . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'not set') . "<br>";
echo "X-Forwarded-For: " . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'not set') . "<br>";
echo "X-Real-IP: " . ($_SERVER['HTTP_X_REAL_IP'] ?? 'not set') . "<br>";

// Test hotspot detection
$clientIP = $_SERVER['REMOTE_ADDR'];
if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
    $clientIP = $_SERVER['HTTP_CF_CONNECTING_IP'];
} elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $clientIP = trim($ips[0]);
}

echo "Detected IP: $clientIP<br>";
echo "Is Hotspot Client: " . (strpos($clientIP, '40.40.40.') === 0 ? 'YES' : 'NO');
?>
