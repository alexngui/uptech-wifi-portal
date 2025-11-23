<?php
$conn = new mysqli("localhost", "root", "", "billing_system");

// Users + their new plaintext passwords
$users = [
    ['username' => 'admin', 'password' => 'admin@25', 'role' => 'admin'],
    ['username' => 'pius',  'password' => 'user123',  'role' => 'user'],
    ['username' => 'mueni', 'password' => 'user123',  'role' => 'user'],
    ['username' => 'mzee',  'password' => 'user123',  'role' => 'user']
];

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);

    // Update only if user exists
    $conn->query("UPDATE users SET password_hash='$hash', role='{$u['role']}' WHERE username='{$u['username']}'");

    // Or insert if not exists
    if ($conn->affected_rows === 0) {
        $account = uniqid("ACC");
        $phone = "07" . rand(10000000, 99999999);
        $stmt = $conn->prepare("INSERT INTO users (username, phone, password_hash, account_number, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $u['username'], $phone, $hash, $account, $u['role']);
        $stmt->execute();
    }

    echo "✅ Reset password for {$u['username']}<br>";
}


