<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = $_POST['code'];

    $stmt = $conn->prepare("SELECT * FROM vouchers WHERE code=? AND status='unused' LIMIT 1");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $voucher = $result->fetch_assoc();

        if (strtotime($voucher['expires_at']) > time()) {
            // mark voucher as used
            $update = $conn->prepare("UPDATE vouchers SET status='used', used_at=NOW() WHERE id=?");
            $update->bind_param("i", $voucher['id']);
            $update->execute();

            echo "✅ Voucher activated. Duration: " . $voucher['duration_days'] . " days, " . $voucher['duration_hours'] . " hours.";
        } else {
            echo "❌ Voucher expired!";
        }
    } else {
        echo "❌ Invalid or already used voucher.";
    }
}
?>

<form method="POST">
    <input type="text" name="code" placeholder="Enter Voucher Code" required>
    <button type="submit">Redeem</button>
</form>
