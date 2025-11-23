<?php
include 'db.php';
require_once 'routeros_api.class.php';

// Log execution
file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "🔄 Starting expired users cleanup\n", FILE_APPEND);

// Find expired transactions that haven't been disconnected
$current_time = date('Y-m-d H:i:s');
$stmt = $conn->prepare("
    SELECT id, phone, mac_address, expiry_time, package_id 
    FROM transactions 
    WHERE status = 'paid' 
    AND expiry_time < ? 
    AND disconnected_at IS NULL
    AND mac_address IS NOT NULL
");
$stmt->bind_param("s", $current_time);
$stmt->execute();
$result = $stmt->get_result();

$expired_users = [];
while ($row = $result->fetch_assoc()) {
    $expired_users[] = $row;
}
$stmt->close();

file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "📋 Found " . count($expired_users) . " expired users\n", FILE_APPEND);

if (empty($expired_users)) {
    exit("No expired users found.\n");
}

// MikroTik configuration
$API = new RouterosAPI();
$mikrotik_ip = "10.8.0.10";
$mikrotik_user = "admin";
$mikrotik_pass = "pass1234";
$mikrotik_port = 8728;

if ($API->connect($mikrotik_ip, $mikrotik_user, $mikrotik_pass, $mikrotik_port)) {
    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "✅ Connected to MikroTik\n", FILE_APPEND);
    
    $disconnected_count = 0;
    
    foreach ($expired_users as $user) {
        $user_id = $user['id'];
        $phone = $user['phone'];
        $mac_address = $user['mac_address'];
        
        file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "🔍 Processing $phone (MAC: $mac_address)\n", FILE_APPEND);
        
        try {
            // Method 1: Remove from active sessions by MAC address
            $active_sessions = $API->comm("/ip/hotspot/active/print", ["?mac-address" => $mac_address]);
            
            if (!empty($active_sessions)) {
                foreach ($active_sessions as $session) {
                    $API->comm("/ip/hotspot/active/remove", [".id" => $session['.id']]);
                    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "✅ Removed active session for $phone\n", FILE_APPEND);
                }
            }
            
            // Method 2: Also remove by username (phone number)
            $active_by_user = $API->comm("/ip/hotspot/active/print", ["?user" => $phone]);
            if (!empty($active_by_user)) {
                foreach ($active_by_user as $session) {
                    $API->comm("/ip/hotspot/active/remove", [".id" => $session['.id']]);
                    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "✅ Removed active session by username for $phone\n", FILE_APPEND);
                }
            }
            
            // Method 3: Remove the user account from MikroTik
            $mikrotik_user_account = $API->comm("/ip/hotspot/user/print", ["?name" => $phone]);
            if (!empty($mikrotik_user_account)) {
                foreach ($mikrotik_user_account as $account) {
                    $API->comm("/ip/hotspot/user/remove", [".id" => $account['.id']]);
                    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "✅ Removed user account for $phone\n", FILE_APPEND);
                }
            }
            
            // Mark as disconnected in database
            $update_stmt = $conn->prepare("UPDATE transactions SET disconnected_at = NOW() WHERE id = ?");
            $update_stmt->bind_param("i", $user_id);
            $update_stmt->execute();
            $update_stmt->close();
            
            $disconnected_count++;
            
        } catch (Exception $e) {
            file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "❌ Error processing $phone: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
    
    $API->disconnect();
    
    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "🎉 Cleanup completed. Disconnected $disconnected_count users\n", FILE_APPEND);
    
} else {
    file_put_contents('disconnect_log.json', date("[Y-m-d H:i:s] ") . "❌ Failed to connect to MikroTik\n", FILE_APPEND);
}

echo "Disconnected $disconnected_count expired users.\n";
?>
