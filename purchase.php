<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $package = $_POST['package'];
    $phone = $_POST['phone'] ?? '';

    // Map package to price + duration (in minutes)
    $plans = [
        "3hrs"   => ["price" => 5,   "duration" => 180],
        "12hrs"  => ["price" => 10,  "duration" => 720],
        "1day"   => ["price" => 30,  "duration" => 1440],
        "1week"  => ["price" => 150, "duration" => 10080],
        "1month" => ["price" => 450, "duration" => 43200],
    ];

    if (!isset($plans[$package])) {
        die("Invalid package.");
    }

    $account_code = strtoupper(substr(md5(time().$phone), 0, 8));
    $expiry = date("Y-m-d H:i:s", strtotime("+".$plans[$package]["duration"]." minutes"));

    // Save to DB
    $stmt = $conn->prepare("INSERT INTO users (phone, package, account_code, expiry) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $phone, $package, $account_code, $expiry);

    if ($stmt->execute()) {
        echo "<h3>✅ Payment successful!</h3>";
        echo "<p>Your Account Code: <b>$account_code</b></p>";
        echo "<p>Valid until: $expiry</p>";
        echo "<a href='index.php'>Back to Login</a>";
    } else {
        echo "Error: " . $conn->error;
    }
}
