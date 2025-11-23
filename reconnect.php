<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mpesa_code = $_POST['mpesa_code'];
    $phone = $_POST['phone'];

    $stmt = $conn->prepare("SELECT * FROM transactions WHERE mpesa_receipt=? AND phone=? AND status='paid' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("ss", $mpesa_code, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $expiry_time = strtotime($row['expiry_time']);
        if ($expiry_time > time()) {
            echo "✅ Welcome back! Your package is still active.";
            // Here, you can redirect to hotspot success page or call Mikrotik API to reconnect
        } else {
            echo "⚠️ Your package has expired.";
        }
    } else {
        echo "❌ Invalid M-Pesa code or phone number.";
    }
}
?>

<form method="POST">
    <label>M-Pesa Code:</label><br>
    <input type="text" name="mpesa_code" required><br><br>
    <label>Phone Number (254...):</label><br>
    <input type="text" name="phone" required><br><br>
    <button type="submit">Reconnect</button>
</form>
