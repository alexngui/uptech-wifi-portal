<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch packages
$packages = $conn->query("SELECT * FROM packages ORDER BY price ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Choose Package - WiFi Billing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .package-card {
            border-radius: 14px;
            transition: transform 0.2s ease-in-out, box-shadow 0.2s;
        }
        .package-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 18px rgba(0,0,0,0.15);
        }
        .card-header {
            font-size: 1.2rem;
            font-weight: bold;
            border-bottom: none;
        }
        .price {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .btn-subscribe {
            border-radius: 8px;
            padding: 10px 20px;
        }
    </style>
</head>
<body>

<div class="container mt-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>📦 Available Packages</h3>
        <a href="user_dashboard.php" class="btn btn-secondary">⬅ Back to Dashboard</a>
    </div>

    <div class="row">
        <?php while ($row = $packages->fetch_assoc()) { ?>
            <div class="col-md-4 mb-4">
                <div class="card package-card shadow-sm">
                    <div class="card-header bg-primary text-white text-center">
                        <?= htmlspecialchars($row['name']) ?>
                    </div>
                    <div class="card-body text-center">
                        <p class="price">KSh <?= number_format($row['price'], 2) ?></p>
                        <p><strong>Duration:</strong> <?= htmlspecialchars($row['duration']) ?></p>
                        <form action="subscribe.php" method="POST">
                            <input type="hidden" name="package_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn btn-success btn-subscribe">✅ Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

</body>
</html>
