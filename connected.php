<?php
session_start();
include 'db.php';

// Retrieve phone number from session
$phone = $_SESSION['phone'] ?? null;

if (!$phone) {
    echo "<h3>No active payment session found.</h3>";
    exit();
}

// Fetch last paid transaction for this phone
$stmt = $conn->prepare("
    SELECT t.id, t.mpesa_receipt, t.expiry_time, u.username, p.name AS package_name, p.duration_value, p.duration_unit
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    JOIN packages p ON t.package_id = p.id
    WHERE t.phone=? AND t.status='paid'
    ORDER BY t.id DESC LIMIT 1
");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
$stmt->close();

if (!$transaction) {
    echo "<h3>Payment not found or not yet confirmed.</h3>";
    exit();
}

$username = $transaction['username'];
$password = $transaction['mpesa_receipt'];
$package = $transaction['package_name'];
$expiry = date("d M Y, H:i", strtotime($transaction['expiry_time']));

// Optional: linkLogin can be saved during captive portal redirect
$linkLogin = $_SESSION['linkLogin'] ?? 'http://login.wifi.local/login';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Connected Successfully</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #1f4037, #99f2c8);
    height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: #fff;
    text-align: center;
    margin: 0;
}
.container {
    background: rgba(255,255,255,0.1);
    padding: 30px;
    border-radius: 20px;
    backdrop-filter: blur(10px);
    box-shadow: 0 0 10px rgba(0,0,0,0.3);
}
h1 {
    font-size: 2rem;
    margin-bottom: 10px;
}
.details {
    margin-top: 20px;
    text-align: left;
    display: inline-block;
    background: rgba(255,255,255,0.15);
    padding: 15px 25px;
    border-radius: 12px;
    line-height: 1.6;
}
.details b {
    color: #00ffae;
}
button {
    margin-top: 25px;
    background: #00c97f;
    color: #fff;
    border: none;
    padding: 12px 30px;
    border-radius: 30px;
    font-size: 1rem;
    cursor: pointer;
    transition: background 0.3s ease;
}
button:hover {
    background: #00a86b;
}
.footer {
    position: absolute;
    bottom: 15px;
    font-size: 0.8rem;
    opacity: 0.8;
}
</style>
</head>
<body>

<div class="container">
    <h1>✅ Payment Successful</h1>
    <p>You’re now connected to the internet.</p>

    <div class="details">
        <p><b>Username:</b> <?php echo htmlspecialchars($username); ?></p>
        <p><b>Password:</b> <?php echo htmlspecialchars($password); ?></p>
        <p><b>Package:</b> <?php echo htmlspecialchars($package); ?></p>
        <p><b>Expires On:</b> <?php echo htmlspecialchars($expiry); ?></p>
    </div>

    <button onclick="window.location.href='<?php echo $linkLogin; ?>'">
        Connect Now
    </button>
</div>

<div class="footer">Powered by UpTech WiFi</div>

</body>
</html>
