<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch packages for dropdown
$packages = $conn->query("SELECT id, name, duration_value, duration_unit, price FROM packages");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package_id = $_POST['package_id'];
    $quantity = (int)$_POST['quantity'];

    for ($i = 0; $i < $quantity; $i++) {
        $code = strtoupper(bin2hex(random_bytes(4))); // 8-char random code
        $stmt = $conn->prepare("INSERT INTO vouchers (code, package_id, status, created_at) VALUES (?, ?, 'unused', NOW())");
        $stmt->bind_param("si", $code, $package_id);
        $stmt->execute();
    }

    header("Location: vouchers.php?success=1");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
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
            <h2>➕ Add Vouchers</h2>

            <form method="post" class="card p-4 shadow-sm">
                <div class="mb-3">
                    <label class="form-label">Select Package</label>
                    <select name="package_id" class="form-select" required>
                        <option value="">-- Choose Package --</option>
                        <?php while ($pkg = $packages->fetch_assoc()) { ?>
                            <option value="<?= $pkg['id'] ?>">
                                <?= $pkg['name'] ?> - <?= $pkg['duration_value'] . ' ' . ucfirst($pkg['duration_unit']) ?> @ <?= $pkg['price'] ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Number of Vouchers</label>
                    <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                </div>

                <button type="submit" class="btn btn-success">Generate Vouchers</button>
                <a href="vouchers.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
