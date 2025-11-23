<?php
include 'db.php';
require_once 'routeros_api.class.php';

// === Capture and log M-Pesa callback data ===
$data = file_get_contents('php://input');
file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "📥 RAW INPUT: " . $data . PHP_EOL, FILE_APPEND);

$callback = json_decode($data, true);
if (!$callback || !isset($callback['Body']['stkCallback'])) {
    http_response_code(400);
    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ Invalid callback structure\n", FILE_APPEND);
    exit("Invalid callback data");
}

$stk = $callback['Body']['stkCallback'];
$resultCode = $stk['ResultCode'];
$resultDesc = $stk['ResultDesc'];

// === Only handle successful payments ===
if ($resultCode == 0) {
    $items = $stk['CallbackMetadata']['Item'];
    $amount = $mpesaReceipt = $phone = $transactionDate = null;

    foreach ($items as $item) {
        if ($item['Name'] == 'Amount') $amount = $item['Value'];
        if ($item['Name'] == 'MpesaReceiptNumber') $mpesaReceipt = $item['Value'];
        if ($item['Name'] == 'PhoneNumber') $phone = $item['Value'];
        if ($item['Name'] == 'TransactionDate') $transactionDate = $item['Value'];
    }

    // === Find the latest pending transaction for this phone ===
    $find = $conn->prepare("SELECT id, user_id, package_id FROM transactions WHERE phone=? AND status='pending' ORDER BY id DESC LIMIT 1");
    $find->bind_param("s", $phone);
    $find->execute();
    $result = $find->get_result();
    $transaction = $result->fetch_assoc();
    $find->close();

    if ($transaction) {
        $trans_id = $transaction['id'];
        $user_id = $transaction['user_id'];
        $package_id = $transaction['package_id'];

        // ✅ Check if already processed
        $check = $conn->prepare("SELECT mpesa_receipt FROM transactions WHERE id=? AND status='paid'");
        $check->bind_param("i", $trans_id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "⚠️ Duplicate callback ignored for $phone (already marked paid)\n", FILE_APPEND);
            $check->close();
            exit();
        }
        $check->close();

        // ✅ Update transaction as paid
        $update = $conn->prepare("UPDATE transactions SET status='paid', mpesa_receipt=?, amount=?, updated_at=NOW() WHERE id=?");
        $update->bind_param("sdi", $mpesaReceipt, $amount, $trans_id);

        if ($update->execute()) {
            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "✅ Successfully updated transaction $trans_id as paid for phone $phone\n", FILE_APPEND);

            // === Get package info ===
            $info = $conn->prepare("SELECT name, duration_value, duration_unit FROM packages WHERE id = ?");
            $info->bind_param("i", $package_id);
            $info->execute();
            $info->bind_result($package_name, $duration_value, $duration_unit);
            $info->fetch();
            $info->close();

            // === Compute expiry time ===
            $expiry = date("Y-m-d H:i:s", strtotime("+$duration_value $duration_unit"));
            $conn->query("UPDATE transactions SET expiry_time='$expiry' WHERE id=$trans_id");

            // === SIMPLIFIED MikroTik integration ===
            $API = new RouterosAPI();
            $API->debug = false;
            $mikrotik_ip = "10.8.0.10";
            $mikrotik_user = "admin";
            $mikrotik_pass = "pass1234";
            $mikrotik_port = 8728;

            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🔌 Attempting to connect to MikroTik at $mikrotik_ip...\n", FILE_APPEND);

            if ($API->connect($mikrotik_ip, $mikrotik_user, $mikrotik_pass, $mikrotik_port)) {
                file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "✅ Connected to MikroTik successfully\n", FILE_APPEND);

                // === SIMPLIFIED: Use TESTING profile and hotspot1 ===
                $profile_name = "TESTING";
                $hotspot_server = "hotspot1";

                // === REMOVE EXISTING USER ===
                file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🗑️ Removing existing user: $phone\n", FILE_APPEND);
                try {
                    $existingUsers = $API->comm("/ip/hotspot/user/print", ["?name" => $phone]);
                    foreach ($existingUsers as $user) {
                        $API->comm("/ip/hotspot/user/remove", [".id" => $user['.id']]);
                    }
                    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "✅ Removed " . count($existingUsers) . " existing users\n", FILE_APPEND);
                } catch (Exception $e) {
                    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "⚠️ No existing users to remove\n", FILE_APPEND);
                }

                // === ADD USER WITH SIMPLE PARAMETERS ===
                file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "👤 Creating user: $phone with password: $mpesaReceipt\n", FILE_APPEND);
                
                try {
                    $addResult = $API->comm("/ip/hotspot/user/add", [
                        "name" => $phone,
                        "password" => $mpesaReceipt,
                        "profile" => $profile_name,
                        "server" => $hotspot_server
                    ]);
                    
                    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "✅ User add command executed\n", FILE_APPEND);
                    
                    // Wait a moment
                    sleep(2);
                    
                    // === VERIFY USER CREATION ===
                    $verifyUsers = $API->comm("/ip/hotspot/user/print", ["?name" => $phone]);
                    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🔍 Verification: Found " . count($verifyUsers) . " users\n", FILE_APPEND);
                    
                    if (count($verifyUsers) > 0) {
                        $user = $verifyUsers[0];
                        file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🎉 USER CREATION SUCCESS!\n", FILE_APPEND);
                        file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "📋 User Details - Name: " . $user['name'] . " | Profile: " . $user['profile'] . " | Server: " . ($user['server'] ?? 'default') . "\n", FILE_APPEND);
                    } else {
                        file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ USER CREATION FAILED - User not found after creation\n", FILE_APPEND);
                        
                        // Try alternative method without server specification
                        file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🔄 Trying alternative user creation...\n", FILE_APPEND);
                        try {
                            $API->comm("/ip/hotspot/user/add", [
                                "name" => $phone,
                                "password" => $mpesaReceipt,
                                "profile" => $profile_name
                            ]);
                            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "✅ Alternative user creation attempted\n", FILE_APPEND);
                        } catch (Exception $e) {
                            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ Alternative creation failed: " . $e->getMessage() . "\n", FILE_APPEND);
                        }
                    }
                    
                } catch (Exception $e) {
                    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ User creation failed: " . $e->getMessage() . "\n", FILE_APPEND);
                }

                $API->disconnect();
                file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "🔌 Disconnected from MikroTik\n", FILE_APPEND);
            } else {
                file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ Failed to connect to MikroTik\n", FILE_APPEND);
            }
        } else {
            file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ Failed to update transaction: " . $update->error . "\n", FILE_APPEND);
        }
        $update->close();
    } else {
        file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "⚠️ No pending transaction found for $phone\n", FILE_APPEND);
    }
} else {
    file_put_contents('callback_log.json', date("[Y-m-d H:i:s] ") . "❌ Payment failed: $resultDesc (Code: $resultCode)\n", FILE_APPEND);
}

http_response_code(200);
echo json_encode(["ResultCode" => 0, "ResultDesc" => "Callback processed successfully"]);
?>
