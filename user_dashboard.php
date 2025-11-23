<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

// Fetch latest transaction (to show current package)
$transaction = $conn->query("
    SELECT t.id, p.name AS package_name, t.amount, t.created_at
    FROM transactions t
    JOIN packages p ON t.package_id = p.id
    WHERE t.user_id=$user_id
    ORDER BY t.created_at DESC LIMIT 1
")->fetch_assoc();

// Fetch all transactions for history
$transactions = $conn->query("
    SELECT t.id, p.name AS package_name, t.amount, t.created_at
    FROM transactions t
    JOIN packages p ON t.package_id = p.id
    WHERE t.user_id=$user_id
    ORDER BY t.created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard - WiFi Billing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .card-header {
            font-weight: bold;
        }
        .btn-primary, .btn-danger {
            border-radius: 8px;
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>👋 Welcome, <?= htmlspecialchars($_SESSION['username']) ?></h3>
        <a href="user_logout.php" class="btn btn-danger">🚪 Logout</a>
    </div>

    <!-- Current Package -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-info text-white">📦 Current Package</div>
        <div class="card-body">
            <?php if ($transaction) { ?>
                <p><strong>Package:</strong> <?= htmlspecialchars($transaction['package_name']) ?></p>
                <p><strong>Amount Paid:</strong> KSh <?= number_format($transaction['amount'], 2) ?></p>
                <p><strong>Subscribed On:</strong> <?= $transaction['created_at'] ?></p>
            <?php } else { ?>
                <p class="text-danger">No active subscription found.</p>
            <?php } ?>
        </div>
    </div>

    <!-- Renew / Buy Package -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-success text-white">🔄 Renew / Buy Package</div>
        <div class="card-body text-center">
            <p>You can renew or buy a new package to continue using the service.</p>
            <a href="user_packages.php" class="btn btn-primary">✅ Choose Package</a>
        </div>
    </div>

    <!-- Transaction History -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">💳 Transaction History</div>
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Package</th>
                        <th>Amount (KSh)</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $transactions->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['package_name']) ?></td>
                            <td><?= number_format($row['amount'], 2) ?></td>
                            <td><?= $row['created_at'] ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
