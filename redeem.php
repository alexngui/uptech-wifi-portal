<?php
session_start();
$conn = new mysqli("localhost", "root", "", "billing_system");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $voucher_code = trim($_POST['voucher_code']);

    // Check voucher validity
    $stmt = $conn->prepare("SELECT v.*, p.name AS package_name, p.price 
                            FROM vouchers v
                            JOIN packages p ON v.package_id = p.id
                            WHERE v.code = ? AND v.status = 'unused' 
                            AND (v.expires_at IS NULL OR v.expires_at > NOW())");
    $stmt->bind_param("s", $voucher_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $voucher = $result->fetch_assoc();

        // Calculate expiry date
        $durationHours = (int)$voucher['duration_hours'];
        $durationDays  = (int)$voucher['duration_days'];
        $totalDuration = ($durationDays > 0 ? "$durationDays days " : "") . ($durationHours > 0 ? "$durationHours hours" : "");
        $expires_at = date("Y-m-d H:i:s", strtotime("+$durationDays days +$durationHours hours"));

        // Insert subscription (no user_id for anonymous)
        $stmt2 = $conn->prepare("INSERT INTO subscriptions (package_id, status, expires_at) VALUES (?, 'active', ?)");
        $stmt2->bind_param("is", $voucher['package_id'], $expires_at);
        $stmt2->execute();

        // Insert transaction record (anonymous user, user_id = NULL)
        $amount = (float)$voucher['price'] ?? 0.00;
        $stmt3 = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, status, created_at) VALUES (NULL, ?, ?, 'success', NOW())");
        $stmt3->bind_param("id", $voucher['package_id'], $amount);
        $stmt3->execute();

        // Mark voucher as used
        $stmt4 = $conn->prepare("UPDATE vouchers SET status='used', used_at=NOW() WHERE id=?");
        $stmt4->bind_param("i", $voucher['id']);
        $stmt4->execute();

        echo "<div style='padding:20px; background:#d4edda; color:#155724; border-radius:8px; max-width:400px; margin:50px auto; text-align:center;'>
                ✅ Voucher Redeemed Successfully!<br>
                🎁 Package: {$voucher['package_name']}<br>
                ⏳ Duration: $totalDuration<br>
                📅 Expires At: $expires_at <br>
                <a href='index.php' style='display:inline-block; margin-top:10px; padding:10px 15px; background:#28a745; color:white; border-radius:6px; text-decoration:none;'>Go Back</a>
              </div>";

    } else {
        echo "<div style='padding:20px; background:#f8d7da; color:#721c24; border-radius:8px; max-width:400px; margin:50px auto; text-align:center;'>
                ❌ Invalid or Expired Voucher!<br>
                <a href='index.php' style='display:inline-block; margin-top:10px; padding:10px 15px; background:#dc3545; color:white; border-radius:6px; text-decoration:none;'>Try Again</a>
              </div>";
    }
}
?>
