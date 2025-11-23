<?php
include 'db.php';

$trans_id = intval($_GET['id'] ?? 0);

if ($trans_id > 0) {
    $stmt = $conn->prepare("UPDATE transactions SET synced=1 WHERE id=?");
    $stmt->bind_param("i", $trans_id);
    $stmt->execute();
}

echo "ok";
