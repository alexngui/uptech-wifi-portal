<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get voucher
$id = $_GET['id'] ?? 0;
$sql = "SELECT * FROM vouchers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$voucher = $stmt->get_result()->fetch_assoc();

if (!$voucher) {
    die("Voucher not found!");
}

// Fetch packages for dropdown
$packages = $conn->query("SELECT id, name, duration_value, duration_unit, price FROM packages");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package_id = $_POST['package_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE vouchers SET package_id = ?, status = ? WHERE id = ?");
    $stmt->bind_param("isi", $package_id, $status, $id);
    $stmt->execute();

    header("Location: vouchers.php?updated=1");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 12px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <?php include 'sidebar.php'; ?>
        <div class="col-md-10 p-4">
            <h2>✏ Edit Voucher</h2>

            <form method="post" class="card p-4 shadow-sm">
                <div class="mb-3">
                    <label class="form-label">Voucher Code</label>
                    <input type="text" class="form-control" value="<?= $voucher['code'] ?>" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">Package</label>
                    <select name="package_id" class="form-select" required>
                        <?php while ($pkg = $packages->fetch_assoc()) { ?>
                            <option value="<?= $pkg['id'] ?>" <?= ($pkg['id'] == $voucher['package_id']) ? 'selected' : '' ?>>
                                <?= $pkg['name'] ?> - <?= $pkg['duration_value'] . ' ' . ucfirst($pkg['duration_unit']) ?> @ <?= $pkg['price'] ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="unused" <?= $voucher['status'] === 'unused' ? 'selected' : '' ?>>Unused</option>
                        <option value="used" <?= $voucher['status'] === 'used' ? 'selected' : '' ?>>Used</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success">Save Changes</button>
                <a href="vouchers.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
</body>
</html>
