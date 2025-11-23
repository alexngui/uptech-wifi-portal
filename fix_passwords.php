<?php
$conn = new mysqli("localhost", "root", "", "billing_system");

$users = [
    ['username' => 'admin', 'password' => 'admin@25', 'role' => 'admin'],
    ['username' => 'pius',  'password' => 'user123',  'role' => 'user'],
    ['username' => 'mueni', 'password' => 'user123',  'role' => 'user'],
    ['username' => 'mzee',  'password' => 'user123',  'role' => 'user']
];

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);

    // overwrite with fresh hash
    $stmt = $conn->prepare("UPDATE users SET password_hash=? WHERE username=?");
    $stmt->bind_param("ss", $hash, $u['username']);
    $stmt->execute();

    echo "✅ Updated {$u['username']} with password {$u['password']}<br>";
}
