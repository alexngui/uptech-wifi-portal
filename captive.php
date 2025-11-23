<?php
// Include your database connection
include 'db.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Get username and password from form
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// Make sure form was submitted
if (!$username || !$password) {
    die("Username or password missing.");
}

// Prepare and execute SQL query to validate user
$sql = "SELECT u.id, u.username, s.status, s.expires_at
        FROM users u
        JOIN subscriptions s ON u.id = s.user_id
        WHERE u.username = ? AND u.password = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $password);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Check subscription status
    if ($user['status'] == 'active' && strtotime($user['expires_at']) > time()) {
        // User is valid, redirect to MikroTik login
        $dst = $_GET['dst'] ?? 'http://www.google.com';
        $username_encoded = urlencode($username);
        $password_encoded = urlencode($password);
        
        // Replace <mikrotik_ip> with your MikroTik hotspot IP (ether2)
        header("Location: http://50.50.50.1/login?username={$username_encoded}&password={$password_encoded}&dst={$dst}");
        exit;
    } else {
        echo "<h2>Subscription expired or inactive.</h2>";
        echo '<a href="login.html">Try Again</a>';
    }
} else {
    echo "<h2>Invalid username or password.</h2>";
    echo '<a href="login.html">Try Again</a>';
}

$conn->close();
?>

