<?php
header("Content-Type: text/plain");
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "billing_user";
$pass = "Alex@5397";
$db   = "billing_system";

// Connect to database
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Map package_id or duration to MikroTik profile
$profile_map = [
    17 => "30DAYS",
    18 => "14DAYS",
    19 => "7DAYS",
    20 => "5DAYS",
    21 => "2DAYS",
    22 => "1DAY",
    23 => "12H",
    24 => "4H",
    25 => "2H",
    26 => "30M",
    27 => "TESTING"
];

// Fetch unpaid users
$result = $conn->query("SELECT username, password, package_id FROM users WHERE synced=0");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $profile = isset($profile_map[$row['package_id']]) ? $profile_map[$row['package_id']] : "Default";

        // Output MikroTik hotspot command
        echo "/ip hotspot user add name=" . $row['username'] .
             " password=" . $row['password'] .
             " profile=" . $profile . "\n";

        // Mark as synced
        $conn->query("UPDATE users SET synced=1 WHERE username='" . $row['username'] . "'");
    }
} else {
    echo "# No new users to sync\n";
}

$conn->close();
?>
