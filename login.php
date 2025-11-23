<?php
// login.php - NAT-aware version
session_start();
include 'db.php';
require_once 'routeros_api.class.php';

// Get the specific phone from URL parameter
$target_phone = $_GET['phone'] ?? '';

// Connect to MikroTik
$API = new RouterosAPI();
$mikrotik_ip = "10.8.0.10";
$mikrotik_user = "admin";
$mikrotik_pass = "pass1234";
$mikrotik_port = 8728;

$login_successful = false;

file_put_contents('/var/www/html/auto_detect.log', 
    date("[Y-m-d H:i:s] ") . "🔍 NAT Login attempt - Phone: " . $target_phone . 
    " - Public IP: " . $_SERVER['REMOTE_ADDR'] . "\n", FILE_APPEND);

if ($API->connect($mikrotik_ip, $mikrotik_user, $mikrotik_pass, $mikrotik_port)) {

    // Get ALL connected hotspot hosts
    $hosts = $API->comm("/ip/hotspot/host/print");
    file_put_contents('/var/www/html/auto_detect.log', 
        date("[Y-m-d H:i:s] ") . "📡 Found " . count($hosts) . " local hotspot hosts\n", FILE_APPEND);

    // Get the specific paid user
    if (!empty($target_phone)) {
        $stmt = $conn->prepare("SELECT phone, mpesa_receipt FROM transactions WHERE phone = ? AND status = 'paid' ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("s", $target_phone);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        if (!empty($users)) {
            $user = $users[0];
            
            // STRATEGY: Try ALL connected devices with this user's credentials
            foreach ($hosts as $host) {
                try {
                    $loginParams = [
                        "user" => $user['phone'],
                        "password" => $user['mpesa_receipt'],
                        "ip" => $host['address'],
                        "mac-address" => $host['mac-address']
                    ];

                    file_put_contents('/var/www/html/auto_detect.log', 
                        date("[Y-m-d H:i:s] ") . "🔄 NAT Login attempt: " . $user['phone'] . 
                        " -> " . $host['address'] . " (" . $host['mac-address'] . ")\n", FILE_APPEND);

                    $loginResult = $API->comm("/ip/hotspot/active/login", $loginParams);

                    // SUCCESS! This device accepted the credentials
                    file_put_contents('/var/www/html/auto_detect.log', 
                        date("[Y-m-d H:i:s] ") . "✅ NAT LOGIN SUCCESS: " . $user['phone'] . 
                        " on device " . $host['address'] . " (" . $host['mac-address'] . ")\n", FILE_APPEND);
                    
                    // Store this device association
                    $update_stmt = $conn->prepare("UPDATE transactions SET mac_address = ? WHERE phone = ? AND status = 'paid' ORDER BY id DESC LIMIT 1");
                    $update_stmt->bind_param("ss", $host['mac-address'], $user['phone']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $login_successful = true;
                    break; // Stop after first success

                } catch (Exception $e) {
                    // Continue to next device
                    continue;
                }
            }
            
            if (!$login_successful) {
                file_put_contents('/var/www/html/auto_detect.log', 
                    date("[Y-m-d H:i:s] ") . "❌ NAT LOGIN FAILED: No device accepted credentials for " . $user['phone'] . "\n", FILE_APPEND);
            }
        }
    }

    $API->disconnect();
}

// If successful, redirect to internet
if ($login_successful) {
    // Give MikroTik a moment to process the login
    sleep(2);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Success!</title>
        <meta http-equiv="refresh" content="2;url=http://www.google.com">
        <style>
            body { font-family: Arial; background: linear-gradient(135deg, #11998e, #d3aaedff); 
                   height: 100vh; display: flex; justify-content: center; align-items: center; color: white; }
            .container { text-align: center; background: rgba(255,255,255,0.1); padding: 30px; border-radius: 15px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h2>✅ Connected!</h2>
            <p>You now have internet access. Redirecting...</p>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// If failed, show device selection or retry page
?>
<!DOCTYPE html>
<html>
<head>
    <title>Connect Your Device</title>
    <style>
        body { font-family: Arial; background: linear-gradient(135deg, #11998e, #d3aaedff); 
               height: 100vh; display: flex; justify-content: center; align-items: center; color: white; }
        .container { text-align: center; background: rgba(255,255,255,0.1); padding: 30px; border-radius: 15px; max-width: 500px; }
        .info-box { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 10px; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h2>🔌 Connect Your Device</h2>
        
        <div class="info-box">
            <p><strong>Auto-connect failed</strong></p>
            <p>Please make sure:</p>
            <ol style="text-align: left;">
                <li>Your device is connected to the WiFi</li>
                <li>You have completed payment</li>
                <li>Try refreshing this page</li>
            </ol>
        </div>

        <p><strong>Phone:</strong> <?php echo htmlspecialchars($target_phone); ?></p>
        
        <button onclick="window.location.reload()" style="background: white; color: #11998e; border: none; padding: 12px 25px; border-radius: 25px; cursor: pointer; font-weight: bold;">
            🔄 Try Auto-Connect Again
        </button>
        
        <p style="margin-top: 20px; font-size: 14px; opacity: 0.8;">
            If this continues to fail, please contact support.
        </p>
    </div>
</body>
</html>
