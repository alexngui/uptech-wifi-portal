<?php
include 'db.php';

// Fetch all paid transactions not yet synced to MikroTik
$stmt = $conn->prepare("
    SELECT t.id AS trans_id, u.phone, u.username, p.name AS package_name, p.duration_value, p.duration_unit
    FROM transactions t
    JOIN users u ON u.id = t.user_id
    JOIN packages p ON p.id = t.package_id
    WHERE t.status='paid' AND t.synced=0
");
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Return JSON
header('Content-Type: application/json');
echo json_encode($users);
