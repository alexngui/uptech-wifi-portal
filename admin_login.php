<?php
session_start();
include 'db.php';

// Debugging mode (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Check user in database
    $stmt = $conn->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Ensure only admin can login here
        if ($user['role'] !== 'admin') {
            echo "<script>alert('❌ Access denied! You are not an admin.'); window.location.href='index.php';</script>";
            exit();
        }

        // Verify password
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_user'] = $user['username'];
            $_SESSION['role'] = 'admin';

            header("Location: dashboard.php");
            exit();
        } else {
            echo "<script>alert('❌ Invalid password!'); window.location.href='index.php';</script>";
        }
    } else {
        echo "<script>alert('❌ Invalid username!'); window.location.href='index.php';</script>";
    }
} else {
    header("Location: index.php");
    exit();
}
?>
