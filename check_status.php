<?php
include 'db.php';
session_start();

$phone = $_SESSION['phone'] ?? null;
if (!$phone) {
    echo json_encode(['status' => 'unknown']);
    exit();
}

$stmt = $conn->prepare("SELECT status FROM transactions WHERE phone=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $phone);
$stmt->execute();
$stmt->bind_result($status);
$stmt->fetch();
$stmt->close();

echo json_encode(['status' => $status ?? 'pending']);
?>
