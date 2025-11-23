<?php
// index.php - Captive portal (packages + voucher + mpesa + admin login)
session_start();
include 'db.php';

// Read MikroTik redirect params
$linkLogin = $_GET['link-login'] ?? null;
$linkOrig  = $_GET['link-orig'] ?? null;

// helpers
function duration_to_modifier($value, $unit) {
    $v = intval($value);
    $u = strtolower($unit);
    if ($u === 'days') return "+{$v} days";
    if ($u === 'hours') return "+{$v} hours";
    if ($u === 'minutes') return "+{$v} minutes";
    return "+{$v} days"; // fallback
}

$alert = null;
$showAutoLoginForm = false;
$autoLoginPayload = [];

// --- Handle POST actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1) Admin login
    if ($action === 'admin_login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if ($row['role'] !== 'admin') {
                $alert = "<div class='alert alert-danger'>Access denied — not an admin.</div>";
            } elseif (password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                header("Location: dashboard.php");
                exit();
            } else {
                $alert = "<div class='alert alert-danger'>Invalid admin password.</div>";
            }
        } else {
            $alert = "<div class='alert alert-danger'>Admin username not found.</div>";
        }
        $stmt->close();
    }

    // 2) Redeem voucher
    elseif ($action === 'redeem_voucher') {
        $voucher_code = trim($_POST['voucher_code'] ?? '');
        $package_id = isset($_POST['package_id']) ? intval($_POST['package_id']) : null;

        // fetch voucher
        $stmt = $conn->prepare("SELECT * FROM vouchers WHERE code = ? AND status = 'unused' LIMIT 1");
        $stmt->bind_param("s", $voucher_code);
        $stmt->execute();
        $res = $stmt->get_result();
        $voucher = $res->fetch_assoc();
        $stmt->close();

        if (!$voucher) {
            $alert = "<div class='alert alert-danger'>Invalid or already used voucher.</div>";
        } else {
            // check voucher expiry column (if set)
            if (!empty($voucher['expires_at']) && strtotime($voucher['expires_at']) < time()) {
                $alert = "<div class='alert alert-danger'>This voucher has expired.</div>";
            } else {
                // compute expiry: prefer package duration if package_id provided; otherwise use voucher durations
                $expires_at = null;
                $package = null;
                if ($package_id) {
                    $stmt = $conn->prepare("SELECT * FROM packages WHERE id = ? LIMIT 1");
                    $stmt->bind_param("i", $package_id);
                    $stmt->execute();
                    $pr = $stmt->get_result();
                    $package = $pr->fetch_assoc();
                    $stmt->close();
                    if ($package) {
                        $modifier = duration_to_modifier($package['duration_value'], $package['duration_unit']);
                        if ($modifier) $expires_at = date("Y-m-d H:i:s", strtotime($modifier));
                    }
                }

                // fallback to voucher duration if not resolved
                if (!$expires_at) {
                    $modifier_parts = [];
                    if ((int)$voucher['duration_days'] > 0) $modifier_parts[] = "+" . (int)$voucher['duration_days'] . " days";
                    if ((int)$voucher['duration_hours'] > 0) $modifier_parts[] = "+" . (int)$voucher['duration_hours'] . " hours";
                    $modifier = implode(' ', $modifier_parts);
                    if ($modifier) $expires_at = date("Y-m-d H:i:s", strtotime($modifier));
                    else $expires_at = date("Y-m-d H:i:s", strtotime("+1 day"));
                }

                // mark voucher used
                $u = $conn->prepare("UPDATE vouchers SET status = 'used', used_at = NOW() WHERE id = ?");
                $u->bind_param("i", $voucher['id']);
                $u->execute();
                $u->close();

                // create subscription (no user_id needed)
                $p_id = $package ? $package['id'] : null;
                $stmt = $conn->prepare("INSERT INTO subscriptions (package_id, status, expires_at) VALUES (?, 'active', ?)");
                $stmt->bind_param("is", $p_id, $expires_at);
                $stmt->execute();
                $stmt->close();

                // insert transaction (anonymous: user_id = NULL)
                $amount = $voucher['value'] ?? 0.00;
                $txstmt = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, status, created_at) VALUES (NULL, ?, ?, 'success', NOW())");
                $txstmt->bind_param("id", $p_id, $amount);
                $txstmt->execute();
                $txstmt->close();

                $pd = $package ? htmlspecialchars($package['name']) : 'Voucher package';
                $alert = "<div class='alert alert-success'>
                            ✅ Voucher applied for <strong>{$pd}</strong>. Access valid until <strong>{$expires_at}</strong>.
                          </div>";

                // Auto-login to MikroTik if link-login present
                if ($linkLogin) {
                    $showAutoLoginForm = true;
                    $autoLoginPayload = [
                        'actionUrl' => $linkLogin,
                        'username' => $voucher_code,
                        'password' => $voucher_code,
                        'dst' => $linkOrig ?? ''
                    ];
                }
            }
        }
    }

    // 3) MPesa reconnect
    elseif ($action === 'mpesa_reconnect') {
        $mpesa_code = trim($_POST['mpesa_code'] ?? '');
        if (!$mpesa_code) {
            $alert = "<div class='alert alert-danger'>Please provide MPesa transaction code.</div>";
        } else {
            // Process MPesa reconnection logic here
            $alert = "<div class='alert alert-success'>✅ MPesa reconnection submitted. Ref: {$mpesa_code}</div>";
        }
    }
}

// Fetch packages for display
$packages = $conn->query("SELECT * FROM packages ORDER BY price ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>UPTECH WIFI LOGIN</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { 
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    font-family: 'Segoe UI', Arial, sans-serif;
    padding: 10px;
}
.portal-box { 
    max-width: 500px; 
    margin: 0 auto; 
    background: white; 
    padding: 20px; 
    border-radius: 15px; 
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}
.header-icon {
    text-align: center;
    margin-bottom: 15px;
}
.uw-logo {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    font-weight: bold;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    margin-bottom: 8px;
}
.brand-name {
    font-size: 20px;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 3px;
}
.brand-subtitle {
    font-size: 12px;
    color: #7f8c8d;
    margin-bottom: 0;
}
.instructions {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 20px;
    border-left: 4px solid #3498db;
}
.instructions h6 {
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 12px;
    text-align: center;
    font-size: 14px;
}
.instructions ol {
    padding-left: 18px;
    margin-bottom: 8px;
    font-size: 13px;
    color: #555;
}
.instructions li {
    margin-bottom: 6px;
    line-height: 1.4;
}
.customer-care {
    font-size: 12px;
    text-align: center;
    margin-top: 12px;
    color: #e74c3c;
    font-weight: 600;
    padding: 6px;
    background: rgba(231, 76, 60, 0.1);
    border-radius: 6px;
}
.package-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-bottom: 20px;
}
.package-box {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border-radius: 12px;
    padding: 15px 10px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    position: relative;
    overflow: hidden;
    min-height: 80px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.package-box::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: 0.5s;
}
.package-box:hover::before {
    left: 100%;
}
.package-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.2);
}
.package-name {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 5px;
    line-height: 1.2;
}
.package-price {
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.5px;
    margin-bottom: 3px;
}
.package-duration {
    font-size: 11px;
    opacity: 0.9;
    line-height: 1.2;
}

/* Service Sections */
.service-section {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 15px;
    margin-bottom: 15px;
    border: 1px solid #e9ecef;
    transition: transform 0.3s ease;
}
.service-section:hover {
    transform: translateY(-2px);
}
.service-header {
    font-size: 16px;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 10px;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.service-description {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 12px;
    text-align: center;
    line-height: 1.3;
}
.form-label {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 6px;
    font-size: 13px;
}
.service-btn {
    width: 100%;
    padding: 10px;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    transition: all 0.3s ease;
    font-size: 14px;
}
.service-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.12);
}

/* Admin Login Section */
.admin-section {
    background: linear-gradient(135deg, #2c3e50, #34495e);
    color: white;
    border-radius: 12px;
    padding: 20px;
    margin-top: 10px;
    transition: transform 0.3s ease;
}
.admin-section:hover {
    transform: translateY(-2px);
}
.admin-header {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 10px;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.admin-description {
    font-size: 12px;
    opacity: 0.9;
    margin-bottom: 15px;
    text-align: center;
    line-height: 1.3;
}
.admin-input {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.3);
    color: white;
    border-radius: 8px;
    padding: 10px 12px;
    margin-bottom: 12px;
    font-size: 13px;
    transition: all 0.3s ease;
}
.admin-input::placeholder {
    color: rgba(255,255,255,0.7);
}
.admin-input:focus {
    background: rgba(255,255,255,0.15);
    border-color: rgba(255,255,255,0.5);
    color: white;
    box-shadow: 0 0 0 2px rgba(255,255,255,0.1);
    transform: translateY(-1px);
}
.admin-btn {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    border: none;
    border-radius: 8px;
    padding: 10px;
    font-weight: 600;
    width: 100%;
    transition: all 0.3s ease;
    font-size: 14px;
}
.admin-btn:hover {
    background: linear-gradient(135deg, #2980b9, #2573a7);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(52, 152, 219, 0.3);
}

/* Popup Overlay Styles */
.overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    z-index: 1000;
    justify-content: center;
    align-items: center;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.popup {
    background-color: white;
    width: 90%;
    max-width: 380px;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.4s ease;
}

@keyframes slideUp {
    from { transform: translateY(50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.popup-header {
    background: linear-gradient(to right, #2c3e50, #4a6491);
    color: white;
    padding: 20px 15px;
    text-align: center;
}

.popup-header h2 {
    font-size: 18px;
    margin-bottom: 8px;
    font-weight: 700;
}

.popup-header p {
    font-size: 13px;
    opacity: 0.9;
}

.popup-content {
    padding: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 14px;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-group input:focus {
    border-color: #3498db;
    outline: none;
    box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1);
    transform: translateY(-1px);
}

.btn-pay {
    display: block;
    width: 100%;
    padding: 14px;
    background: linear-gradient(to right, #3498db, #2980b9);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s;
}
.btn-pay:hover {
    background: linear-gradient(to right, #2980b9, #2573a7);
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(52, 152, 219, 0.3);
}

.close-btn {
    position: absolute;
    top: 12px;
    right: 12px;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 18px;
    color: white;
    cursor: pointer;
    transition: all 0.3s;
}
.close-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.amount-display {
    text-align: center;
    font-size: 18px;
    margin-bottom: 15px;
    color: #2c3e50;
    font-weight: bold;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 8px;
}
.amount-display span {
    color: #e74c3c;
}

@media (max-width: 480px) {
    .portal-box {
        padding: 15px 12px;
    }
    .package-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }
    .popup-content {
        padding: 15px;
    }
    .uw-logo {
        width: 50px;
        height: 50px;
        font-size: 20px;
    }
    .brand-name {
        font-size: 18px;
    }
    .package-box {
        padding: 12px 8px;
        min-height: 70px;
    }
    .package-name {
        font-size: 12px;
    }
    .package-price {
        font-size: 14px;
    }
    .package-duration {
        font-size: 10px;
    }
}

@media (max-width: 360px) {
    .package-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>
<body>
<div class="portal-box">
  <!-- Header with UW Icon -->
  <div class="header-icon">
    <div class="uw-logo">UW</div>
    <div class="brand-name">UPTECH WIFI</div>
    <p class="brand-subtitle">Fast & Reliable Internet</p>
  </div>

  <?php if ($alert) echo $alert; ?>

  <!-- Instructions -->
  <div class="instructions">
    <h6>How To Purchase:</h6>
    <ol>
      <li>Tap on your preferred package.</li>
      <li>Enter your phone number.</li>
      <li>Click "PAY NOW"</li>
      <li>Enter your m-pesa pin, wait for 30sec for mpesa authentication.</li>
    </ol>
    <div class="customer-care">
      <i class="fas fa-phone-alt"></i> CUSTOMER CARE: 0759215592 / 0798826821
    </div>
  </div>

  <!-- Package Selection in Compact Boxes -->
  <div class="package-grid">
    <?php while ($pkg = $packages->fetch_assoc()): ?>
      <button class="package-box package-select" 
              type="button"
              data-package-id="<?= intval($pkg['id']) ?>"
              data-package-name="<?= htmlspecialchars($pkg['name']) ?>"
              data-package-price="<?= number_format($pkg['price'], 0) ?>">
        <div class="package-name"><?= htmlspecialchars($pkg['name']) ?></div>
        <div class="package-price">KSH <?= number_format($pkg['price'], 0) ?></div>
        <div class="package-duration">Unlimited Access</div>
      </button>
    <?php endwhile; ?>
  </div>

  <!-- Reconnect Account Section -->
  <div class="service-section">
    <div class="service-header">
      <i class="fas fa-wifi"></i> Reconnect account
    </div>
    <div class="service-description">
      Enter mpesa code below from the payment you made<br>
      <small>eg: QAHPQWWZRR</small>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="mpesa_reconnect">
      <div class="mb-3">
        <label class="form-label">Enter Mpesa Code you paid with</label>
        <input type="text" name="mpesa_code" class="form-control" placeholder="Enter Mpesa Code" required>
      </div>
      <button type="submit" class="service-btn" style="background: linear-gradient(135deg, #27ae60, #229954); color: white;">
        <i class="fas fa-sync-alt"></i> Reconnect
      </button>
    </form>
  </div>

  <!-- Voucher Recharge Section -->
  <div class="service-section">
    <div class="service-header">
      <i class="fas fa-ticket-alt"></i> Voucher recharge
    </div>
    <div class="service-description">
      Call admin for voucher recharge incase your payment is successful
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="redeem_voucher">
      <div class="mb-3">
        <label class="form-label">Enter voucher code</label>
        <input type="text" name="voucher_code" class="form-control" placeholder="Enter voucher code" required>
      </div>
      <button type="submit" class="service-btn" style="background: linear-gradient(135deg, #e67e22, #d35400); color: white;">
        <i class="fas fa-bolt"></i> Activate voucher
      </button>
    </form>
  </div>

  <!-- Admin Login Section -->
  <div class="admin-section">
    <div class="admin-header">
      <i class="fas fa-lock"></i> ADMIN ACCESS
    </div>
    <div class="admin-description">
      Enter your username plus password to login
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="admin_login">
      <div class="mb-3">
        <label class="form-label text-white">Username</label>
        <input type="text" name="username" class="form-control admin-input" placeholder="Username" required>
      </div>
      <div class="mb-3">
        <label class="form-label text-white">Password</label>
        <input type="password" name="password" class="form-control admin-input" placeholder="Password" required>
      </div>
      <button type="submit" class="admin-btn">
        <i class="fas fa-sign-in-alt"></i> Login as Admin
      </button>
    </form>
  </div>
</div>

<!-- Payment Popup Overlay -->
<div class="overlay" id="paymentOverlay">
  <div class="popup">
    <button class="close-btn" id="closeOverlay">&times;</button>
    <div class="popup-header">
      <h2>ENTER SAFARICOM PHONE NUMBER</h2>
      <p>Enter phone number below and click PAY NOW</p>
    </div>
    
    <div class="popup-content">
      <div class="amount-display">
        You are about to pay KSH: <span id="packagePrice">5</span>
      </div>
      
      <form id="paymentForm" action="pay.php" method="POST">
        <input type="hidden" id="packageId" name="package_id" value="">
        <input type="hidden" id="packageName" name="package_name" value="">
        
        <div class="form-group">
          <label for="phoneNumber">Safaricom Phone Number</label>
          <input type="tel" id="phoneNumber" name="phone" class="form-control" placeholder="e.g. 0712345678" required pattern="[0-9]{10}">
        </div>
        
        <button type="submit" class="btn-pay">
          <i class="fas fa-lock"></i> PAY NOW
        </button>
      </form>
    </div>
  </div>
</div>

<?php if ($showAutoLoginForm && !empty($autoLoginPayload)): ?>
  <!-- Auto submit to MikroTik to finalise hotspot login (username/password = voucher code) -->
  <form id="mtlogin" method="post" action="<?=htmlspecialchars($autoLoginPayload['actionUrl'])?>" style="display:none;">
    <input type="hidden" name="username" value="<?=htmlspecialchars($autoLoginPayload['username'])?>">
    <input type="hidden" name="password" value="<?=htmlspecialchars($autoLoginPayload['password'])?>">
    <input type="hidden" name="dst" value="<?=htmlspecialchars($autoLoginPayload['dst'])?>">
  </form>
  <script>
    // auto-submit after short delay to allow user see success message
    setTimeout(function(){ document.getElementById('mtlogin').submit(); }, 1200);
  </script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const packageButtons = document.querySelectorAll('.package-select');
    const overlay = document.getElementById('paymentOverlay');
    const closeBtn = document.getElementById('closeOverlay');
    const packagePrice = document.getElementById('packagePrice');
    const packageId = document.getElementById('packageId');
    const packageName = document.getElementById('packageName');
    const paymentForm = document.getElementById('paymentForm');
    
    // Show overlay when package is clicked
    packageButtons.forEach(button => {
        button.addEventListener('click', function() {
            const price = this.getAttribute('data-package-price');
            const id = this.getAttribute('data-package-id');
            const name = this.getAttribute('data-package-name');
            
            packagePrice.textContent = price;
            packageId.value = id;
            packageName.value = name;
            
            overlay.style.display = 'flex';
        });
    });
    
    // Close overlay when close button is clicked
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            overlay.style.display = 'none';
        });
    }
    
    // Close overlay when clicking outside the popup
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.style.display = 'none';
            }
        });
    }
    
    // Form validation before submission
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            const phoneNumber = document.getElementById('phoneNumber').value;
            
            // Basic validation for Kenyan phone numbers
            if (!/^[0-9]{10}$/.test(phoneNumber)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit Safaricom phone number (e.g., 0712345678)');
                return false;
            }
            
            // Additional validation for Safaricom numbers
            if (!/^(07|01)[0-9]{8}$/.test(phoneNumber)) {
                e.preventDefault();
                alert('Please enter a valid Safaricom phone number starting with 07 or 01');
                return false;
            }
            
            // If validation passes, the form will submit to pay.php
            return true;
        });
    }
});
</script>

</body>
</html>
