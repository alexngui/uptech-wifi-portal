<?php
session_start();
include 'db.php';

// Protect user route
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['package_id'])) {
    $package_id = intval($_POST['package_id']);

    // Get package details
    $stmt = $conn->prepare("SELECT * FROM packages WHERE id = ?");
    $stmt->bind_param("i", $package_id);
    $stmt->execute();
    $package = $stmt->get_result()->fetch_assoc();

    if ($package) {
        $duration = $package['duration'];
        $amount = $package['price'];

        // Set subscription dates
        $start_date = date("Y-m-d H:i:s");
        $end_date = date("Y-m-d H:i:s", strtotime("+$duration days"));

        // Insert subscription
        $stmt = $conn->prepare("INSERT INTO subscriptions (user_id, package_id, status, created_at, expires_at) VALUES (?, ?, 'active', ?, ?)");
        $stmt->bind_param("iiss", $user_id, $package_id, $start_date, $end_date);
        $stmt->execute();

        // Insert transaction
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, created_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iids", $user_id, $package_id, $amount, $start_date);
        $stmt->execute();

        $success = true;
    } else {
        $error = "⚠ Package not found.";
    }
} else {
    $error = "⚠ Invalid request.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Subscription Renewal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .card {
            border-radius: 15px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            margin-top: 80px;
        }
        .success-icon {
            font-size: 4rem;
            color: #28a745;
        }
        .error-icon {
            font-size: 4rem;
            color: #dc3545;
        }
    </style>
</head>
<body>
<div class="container d-flex justify-content-center">
    <div class="card p-5 col-md-6 text-center">
        <?php if (isset($success) && $success) { ?>
            <div class="success-icon">✅</div>
            <h3 class="mt-3">Subscription Successful!</h3>
            <p class="text-muted">You have subscribed to <strong><?= htmlspecialchars($package['name']) ?></strong></p>
            <p><strong>Amount Paid:</strong> KSh <?= number_format($package['price'], 2) ?></p>
            <p><strong>Valid Until:</strong> <?= $end_date ?></p>
            <a href="user_dashboard.php" class="btn btn-primary mt-3">Go to Dashboard</a>
        <?php } else { ?>
            <div class="error-icon">❌</div>
            <h3 class="mt-3">Subscription Failed</h3>
            <p class="text-danger"><?= $error ?? 'Something went wrong.' ?></p>
            <a href="user_packages.php" class="btn btn-secondary mt-3">Back to Packages</a>
        <?php } ?>
    </div>
</div>
</body>
</html>
