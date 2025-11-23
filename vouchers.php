<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch vouchers with package info
$sql = "SELECT v.id, v.code, v.status, v.created_at, 
               p.name AS package_name, p.duration_value, p.duration_unit, p.price
        FROM vouchers v
        JOIN packages p ON v.package_id = p.id
        ORDER BY v.created_at DESC";
$vouchers = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Vouchers</title>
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
            <h2>🎟 Manage Vouchers</h2>

            <a href="add_voucher.php" class="btn btn-primary mb-3">➕ Add Voucher</a>

            <table class="table table-striped">
                <tr>
                    <th>ID</th>
                    <th>Code</th>
                    <th>Package</th>
                    <th>Duration</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
                <?php while ($row = $vouchers->fetch_assoc()) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= $row['code'] ?></td>
                        <td><?= $row['package_name'] ?></td>
                        <td><?= $row['duration_value'] . ' ' . ucfirst($row['duration_unit']) ?></td>
                        <td><?= $row['price'] ?></td>
                        <td>
                            <?php if ($row['status'] === 'unused') { ?>
                                <span class="badge bg-success">Unused</span>
                            <?php } else { ?>
                                <span class="badge bg-secondary">Used</span>
                            <?php } ?>
                        </td>
                        <td><?= $row['created_at'] ?></td>
                        <td>
                            <a href="edit_voucher.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">✏ Edit</a>
                            <a href="delete_voucher.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this voucher?')">🗑 Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </div>
</div>
</body>
</html>

>

