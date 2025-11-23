<?php
session_start();
include "config.php";
require("routeros_api.class.php");

$username = $_POST['username'];
$password = $_POST['password'];

// 1. Check user in DB
$sql = "SELECT * FROM users WHERE username=? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        // 2. Check subscription
        $sub_sql = "SELECT * FROM subscriptions 
                    WHERE user_id=? AND expiry_date >= NOW() AND status='active' 
                    LIMIT 1";
        $sub_stmt = $conn->prepare($sub_sql);
        $sub_stmt->bind_param("i", $user['id']);
        $sub_stmt->execute();
        $sub_result = $sub_stmt->get_result();

        if ($sub_result->num_rows > 0) {
            // ✅ Subscription valid → allow login via MikroTik
            $API = new RouterosAPI();
            $API->debug = false;

            if ($API->connect('192.168.88.1', 'admin', 'routerpassword')) {
                // Add user to active sessions
                $API->comm("/ip/hotspot/active/login", array(
                    "user" => $username,
                    "password" => $password
                ));
                $API->disconnect();
            }

            $_SESSION['user_id'] = $user['id'];
            header("Location: success.php");
            exit();

        } else {
            // ❌ Expired subscription
            header("Location: expired.php");
            exit();
        }

    } else {
        $_SESSION['error'] = "Invalid password!";
        header("Location: captive.php");
        exit();
    }
} else {
    $_SESSION['error'] = "User not found!";
    header("Location: captive.php");
    exit();
}
?>
