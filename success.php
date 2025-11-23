<?php
include 'db.php';

$phone = $_GET['phone'] ?? '';

// Check the latest transaction for this phone
$stmt = $conn->prepare("SELECT t.*, p.name as package_name, p.duration_value, p.duration_unit
                       FROM transactions t
                       LEFT JOIN packages p ON t.package_id = p.id
                       WHERE t.phone = ?
                       ORDER BY t.id DESC LIMIT 1");
$stmt->bind_param("s", $phone);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();
$stmt->close();

// Get M-Pesa receipt for login
$mpesa_receipt = $transaction['mpesa_receipt'] ?? '';

// Calculate remaining time if expiry is set
$expiry_info = '';
if (!empty($transaction['expiry_time'])) {
    $expiry_time = strtotime($transaction['expiry_time']);
    $current_time = time();
    $remaining_seconds = $expiry_time - $current_time;

    if ($remaining_seconds > 0) {
        $days = floor($remaining_seconds / (60 * 60 * 24));
        $hours = floor(($remaining_seconds % (60 * 60 * 24)) / (60 * 60));
        $minutes = floor(($remaining_seconds % (60 * 60)) / 60);

        if ($days > 0) {
            $expiry_info = "Expires in: $days days, $hours hours";
        } elseif ($hours > 0) {
            $expiry_info = "Expires in: $hours hours, $minutes minutes";
        } else {
            $expiry_info = "Expires in: $minutes minutes";
        }
    } else {
        $expiry_info = "Package expired";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Successful</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #11998e, #d3aaedff);
    height: 100vh;
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    color: #fff;
    flex-direction: column;
}
.container {
    background: rgba(255, 255, 255, 0.1);
    padding: 30px 50px;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    text-align: center;
    max-width: 500px;
    width: 90%;
}
.icon {
    font-size: 70px;
    color: #fff;
    margin-bottom: 15px;
}
h1 {
    font-size: 2rem;
    margin: 0;
}
p {
    font-size: 1rem;
    opacity: 0.9;
    margin: 10px 0 5px;
}
.btn {
    background: #fff;
    color: #11998e;
    text-decoration: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-weight: 600;
    transition: 0.3s ease;
    display: inline-block;
    margin-top: 15px;
    border: none;
    cursor: pointer;
}
.btn:hover {
    background: #f2f2f2;
    transform: translateY(-2px);
}
.footer {
    margin-top: 20px;
    font-size: 0.8rem;
    opacity: 0.7;
}
.receipt-details {
    background: rgba(255, 255, 255, 0.2);
    padding: 20px;
    border-radius: 15px;
    margin: 20px 0;
    text-align: left;
}
.receipt-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}
.receipt-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
}
.receipt-label {
    font-weight: 600;
    min-width: 120px;
}
.receipt-value {
    text-align: right;
    flex-grow: 1;
}
.status-badge {
    background: rgba(255,255,255,0.3);
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 0.9rem;
    margin: 10px 0;
}
.auto-login {
    background: rgba(255,255,255,0.3);
    padding: 15px;
    border-radius: 10px;
    margin: 15px 0;
}
.expiry-info {
    background: rgba(255,255,255,0.2);
    padding: 10px 15px;
    border-radius: 10px;
    margin: 10px 0;
    border-left: 4px solid #4CAF50;
}
.countdown {
    font-weight: bold;
    color: #4CAF50;
}
.device-connected {
    background: rgba(76, 175, 80, 0.3);
    padding: 10px 15px;
    border-radius: 10px;
    margin: 10px 0;
    border-left: 4px solid #4CAF50;
}
.device-disconnected {
    background: rgba(255, 68, 68, 0.3);
    padding: 10px 15px;
    border-radius: 10px;
    margin: 10px 0;
    border-left: 4px solid #ff4444;
}
</style>
</head>
<body>

<div class="container">
    <?php if ($transaction && $transaction['status'] === 'paid'): ?>
        <div class="icon">✅</div>
        <h1>Payment Successful!</h1>
        <div class="status-badge">✅ ACTIVE</div>

        <div class="receipt-details">
            <div class="receipt-item">
                <span class="receipt-label">Package:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($transaction['package_name'] ?? 'N/A'); ?></span>
            </div>

            <div class="receipt-item">
                <span class="receipt-label">Amount:</span>
                <span class="receipt-value">KES <?php echo number_format($transaction['amount'], 2); ?></span>
            </div>

            <div class="receipt-item">
                <span class="receipt-label">Phone:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($phone); ?></span>
            </div>

            <?php if (!empty($transaction['mpesa_receipt'])): ?>
            <div class="receipt-item">
                <span class="receipt-label">M-Pesa Code:</span>
                <span class="receipt-value"><?php echo htmlspecialchars($transaction['mpesa_receipt']); ?></span>
            </div>
            <?php endif; ?>

            <!-- EXPIRY INFORMATION -->
            <?php if (!empty($transaction['expiry_time'])): ?>
            <div class="receipt-item">
                <span class="receipt-label">Expiry Date:</span>
                <span class="receipt-value">
                    <?php echo date('M j, Y g:i A', strtotime($transaction['expiry_time'])); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- DEVICE CONNECTION STATUS -->
        <?php if (!empty($transaction['mac_address'])): ?>
        <div class="device-connected">
            <span>🔗 Device Connected: <?php echo htmlspecialchars($transaction['mac_address']); ?></span>
        </div>
        <?php elseif ($transaction['disconnected_at']): ?>
        <div class="device-disconnected">
            <span>🔴 Disconnected at: <?php echo date('M j, Y g:i A', strtotime($transaction['disconnected_at'])); ?></span>
        </div>
        <?php else: ?>
        <div class="expiry-info">
            <span>⏳ Waiting for device connection...</span>
        </div>
        <?php endif; ?>

        <!-- EXPIRY COUNTDOWN -->
        <?php if (!empty($expiry_info)): ?>
        <div class="expiry-info">
            <span class="countdown">⏰ <?php echo $expiry_info; ?></span>
        </div>
        <?php endif; ?>

        <!-- PACKAGE DURATION INFO -->
        <?php if (!empty($transaction['duration_value']) && !empty($transaction['duration_unit'])): ?>
        <div class="expiry-info">
            <span>📦 Package Duration: <?php echo $transaction['duration_value'] . ' ' . $transaction['duration_unit']; ?></span>
        </div>
        <?php endif; ?>

        <div class="auto-login">
            <h4>🔑 Auto Login</h4>
            <p>We're connecting you to the internet...</p>
            <div id="countdown">Redirecting in <span id="timer">5</span> seconds</div>
        </div>

        <script>
            // Countdown and auto-redirect to login.php WITH phone parameter
            let seconds = 5;
            const timerElement = document.getElementById('timer');
            const countdown = setInterval(() => {
                seconds--;
                timerElement.textContent = seconds;

                if (seconds <= 0) {
                    clearInterval(countdown);
                    // Redirect to login.php with phone parameter
                    window.location.href = 'login.php?phone=<?php echo urlencode($phone); ?>';
                }
            }, 1000);

            // Manual login button
            function manualLogin() {
                window.location.href = 'login.php?phone=<?php echo urlencode($phone); ?>';
            }
        </script>

        <button onclick="manualLogin()" class="btn">Connect Now</button>

    <?php elseif ($transaction && $transaction['status'] === 'pending'): ?>
        <div class="icon">⏳</div>
        <h1>Payment Processing</h1>
        <div class="status-badge">⏳ PENDING</div>
        <p>Your payment is being processed. Please wait...</p>
        <script>
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        </script>

    <?php else: ?>
        <div class="icon">❌</div>
        <h1>Payment Not Found</h1>
        <p>No transaction found for this phone number.</p>
    <?php endif; ?>

    <a href="index.php" class="btn">Go Home</a>
    <div class="footer">Powered by UpTech WiFi</div>
</div>

</body>
</html>
