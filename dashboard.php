<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ===== Fetch Stats =====
$total_users = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'] ?? 0;
$total_packages = $conn->query("SELECT COUNT(*) AS count FROM packages")->fetch_assoc()['count'] ?? 0;
$total_vouchers = $conn->query("SELECT COUNT(*) AS count FROM vouchers")->fetch_assoc()['count'] ?? 0;
$total_income = $conn->query("SELECT IFNULL(SUM(amount),0) AS total FROM transactions WHERE status='paid'")->fetch_assoc()['total'] ?? 0;
$today_income = $conn->query("
    SELECT IFNULL(SUM(amount),0) AS total 
    FROM transactions 
    WHERE status='paid' AND DATE(created_at) = CURDATE()
")->fetch_assoc()['total'] ?? 0;

$month_income = $conn->query("
    SELECT IFNULL(SUM(amount),0) AS total 
    FROM transactions 
    WHERE status='paid' 
    AND MONTH(created_at) = MONTH(CURDATE()) 
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc()['total'] ?? 0;

// Revenue chart - initialize arrays first
$dates = [];
$revenueData = [];

$result = $conn->query("
    SELECT DATE(created_at) as date, SUM(amount) as total 
    FROM transactions 
    WHERE status='paid' 
    GROUP BY DATE(created_at) 
    ORDER BY DATE(created_at) DESC 
    LIMIT 7
");

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dates[] = $row['date'];
        $revenueData[] = $row['total'];
    }
}

// Reverse arrays for chart (oldest first)
$dates = array_reverse($dates);
$revenueData = array_reverse($revenueData);

// Recent transactions (last 5)
$transactions = $conn->query("
    SELECT t.id, u.username, p.name AS package, t.amount, t.status, t.created_at 
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    LEFT JOIN packages p ON t.package_id = p.id
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$transactions = $transactions ?? [];

// New users (last 5)
$new_users = $conn->query("
    SELECT id, username, phone, created_at 
    FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
");
$new_users = $new_users ?? [];

?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f3c3a1ff; }
        .card { border-radius: 12px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>

        <!-- Main Content -->
        <div class="col-md-10 p-4">
            <h2>📊 Dashboard Overview</h2>

            <!-- Top Stats -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-primary text-white">
                        <h4><?= $total_users ?></h4>
                        <p>Total Users</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-success text-white">
                        <h4><?= $total_packages ?></h4>
                        <p>Total Packages</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-warning text-dark">
                        <h4><?= $total_vouchers ?></h4>
                        <p>Active Vouchers</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-danger text-white">
                        <h4>Ksh <?= number_format($total_income, 2) ?></h4>
                        <p>Total Income</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-info text-white">
                        <h4>Ksh <?= number_format($today_income, 2) ?></h4>
                        <p>Today’s Income</p>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center p-3 bg-secondary text-white">
                        <h4>Ksh <?= number_format($month_income, 2) ?></h4>
                        <p>This Month</p>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="card p-4 mb-4">
                <h5>📈 Revenue (Last 7 Days)</h5>
                <canvas id="revenueChart"></canvas>
            </div>

            <!-- Recent Transactions & New Users -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card p-3">
                        <h5>💰 Recent Transactions</h5>
                        <table class="table table-sm">
                            <tr><th>User</th><th>Package</th><th>Amount</th><th>Status</th></tr>
                            <?php while ($row = $transactions->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row['username'] ?? 'N/A' ?></td>
                                    <td><?= $row['package'] ?? 'N/A' ?></td>
                                    <td><?= $row['amount'] ?></td>
                                    <td><?= $row['status'] ?></td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card p-3">
                        <h5>👥 New Users</h5>
                        <table class="table table-sm">
                            <tr><th>Username</th><th>Phone</th><th>Joined</th></tr>
                            <?php while ($row = $new_users->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row['username'] ?></td>
                                    <td><?= $row['phone'] ?></td>
                                    <td><?= $row['created_at'] ?></td>
                                </tr>
                            <?php } ?>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Chart Script -->
<script>
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($dates) ?>,
        datasets: [{
            label: 'Revenue (Ksh)',
            data: <?= json_encode($revenueData) ?>,
            borderColor: 'blue',
            backgroundColor: 'rgba(0,123,255,0.2)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } }
    }
});
</script>

</body>
</html>
