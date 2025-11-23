<?php
session_start();
include 'db.php';

// --- Configuration ---
$consumerKey = "M8Azy5Lj7ShPBccyM4d6gCRjGLbED3h7FGRuU8klGVZ0dQ0x";
$consumerSecret = "hZf3lJeMsMmw4TRuGA6hyuHfpMryOQhRvgi5J7UGtifpo00SFtRgQMNLQNZQ9dkg";
$BusinessShortCode = "174379";
$Passkey = "bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919";
$CallBackURL = "https://router.uptechwifi.xyz/callback.php";

// --- Input from form ---
$user_id = $_SESSION['user_id'] ?? 1; // Adjust based on your session
$package_id = $_POST['package_id'] ?? 0;
$phone = $_POST['phone'] ?? '';

if (empty($phone)) {
    die("❌ Please enter your phone number.");
}

// --- Normalize phone number ---
$phone = preg_replace('/\s+/', '', $phone);
if (substr($phone, 0, 1) === '0') {
    $phone = '254' . substr($phone, 1);
}
if (substr($phone, 0, 3) !== '254') {
    die("❌ Invalid phone format. Use 07XXXXXXXX or 2547XXXXXXXX.");
}

// --- Fetch package details from DB ---
$stmt = $conn->prepare("SELECT price, name FROM packages WHERE id = ?");
$stmt->bind_param("i", $package_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("❌ Invalid package selected. Please choose a valid package.");
}

$package = $result->fetch_assoc();
$amount = (float)$package['price'];
$package_name = $package['name'];

// --- Generate timestamp and password ---
$Timestamp = date("YmdHis");
$Password = base64_encode($BusinessShortCode . $Passkey . $Timestamp);

// --- Get Access Token ---
$url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
$curl = curl_init($url);
curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json; charset=utf8']);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_USERPWD, $consumerKey . ':' . $consumerSecret);
$result = curl_exec($curl);
$result = json_decode($result);
$access_token = $result->access_token ?? '';
curl_close($curl);

if (!$access_token) {
    die("❌ Failed to generate access token");
}

// --- Initiate STK Push ---
$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
curl_setopt($curl, CURLOPT_HTTPHEADER, [
    'Content-Type:application/json',
    'Authorization:Bearer ' . $access_token
]);

$curl_post_data = [
    'BusinessShortCode' => $BusinessShortCode,
    'Password' => $Password,
    'Timestamp' => $Timestamp,
    'TransactionType' => 'CustomerPayBillOnline',
    'Amount' => $amount,
    'PartyA' => $phone,
    'PartyB' => $BusinessShortCode,
    'PhoneNumber' => $phone,
    'CallBackURL' => $CallBackURL,
    'AccountReference' => "User_$user_id",
    'TransactionDesc' => "Payment for $package_name"
];

$data_string = json_encode($curl_post_data);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_POST, true);
curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);

$curl_response = curl_exec($curl);
curl_close($curl);

$response = json_decode($curl_response, true);

// --- Save transaction to DB ---
if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, phone, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iids", $user_id, $package_id, $amount, $phone);
    if ($stmt->execute()) {
        $transaction_id = $stmt->insert_id;
        $_SESSION['pending_transaction'] = $transaction_id;
    }
    $stmt->close();
    $status = "pending";
} else {
    $status = "failed";
    $error_message = $response['errorMessage'] ?? 'Unknown error';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Processing Payment...</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0b132b, #1c2541, #3a506b);
    color: #fff;
    display: flex;
    justify-content: center;
    align-items: center;
    flex-direction: column;
    height: 100vh;
    margin: 0;
}
.loader {
    border: 6px solid rgba(255, 255, 255, 0.2);
    border-top: 6px solid #4CAF50;
    border-radius: 50%;
    width: 80px;
    height: 80px;
    animation: spin 1s linear infinite;
    margin-bottom: 25px;
}
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

.progress-container {
    width: 80%;
    max-width: 400px;
    background: rgba(255,255,255,0.1);
    border-radius: 50px;
    height: 12px;
    overflow: hidden;
    margin: 10px 0 20px;
}
.progress-bar {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg, #4CAF50, #2ECC71);
    border-radius: 50px;
    transition: width 0.5s ease;
}
.msg {
    font-size: 1.1rem;
    text-align: center;
    margin-bottom: 20px;
}
.btn {
    background: #4CAF50;
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 25px;
    cursor: pointer;
    font-size: 1rem;
    text-decoration: none;
    display: inline-block;
    margin: 5px;
}
</style>
</head>
<body>
<?php if ($status === "pending"): ?>
    <div class="loader"></div>
    <div class="progress-container">
        <div class="progress-bar" id="progressBar"></div>
    </div>
    <div class="msg" id="message">
        <h3>✅ STK Push Sent!</h3>
        <p>Check your phone <strong><?php echo htmlspecialchars($phone); ?></strong> to complete payment</p>
        <p>Package: <strong><?php echo htmlspecialchars($package_name); ?></strong> - KES <?php echo number_format($amount, 2); ?></p>
    </div>
    
    <script>
        // Animate progress bar
        let progress = 0;
        const progressBar = document.getElementById('progressBar');
        const interval = setInterval(() => {
            progress += 1;
            progressBar.style.width = progress + '%';
            if (progress >= 100) {
                clearInterval(interval);
                // Redirect to success page after animation
                setTimeout(() => {
                    window.location.href = 'success.php?phone=<?php echo urlencode($phone); ?>';
                }, 2000);
            }
        }, 50);
        
        // Alternative: Redirect to success page after 10 seconds
        setTimeout(() => {
            window.location.href = 'success.php?phone=<?php echo urlencode($phone); ?>';
        }, 10000);
    </script>
<?php else: ?>
    <div class="msg">
        <h3>❌ Payment Failed</h3>
        <p><?php echo htmlspecialchars($error_message ?? 'Failed to initiate payment'); ?></p>
        <a href="index.php" class="btn">Try Again</a>
    </div>
<?php endif; ?>
</body>
</html>
