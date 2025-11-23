<?php
include 'db.php';

$phone = $_GET['phone'] ?? null;
if (!$phone) {
    echo json_encode(["status" => "error", "message" => "No phone"]);
    exit;
}

$stmt = $conn->prepare("SELECT status FROM transactions WHERE phone=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $phone);
$stmt->execute();
$stmt->bind_result($status);
$stmt->fetch();
$stmt->close();

if ($status === 'paid') {
    echo json_encode(["status" => "paid"]);
} else {
    echo json_encode(["status" => "pending"]);
}
?>
