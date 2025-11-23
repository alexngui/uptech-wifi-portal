<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// === Add Transaction ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $user_id = $_POST['user_id'];
    $package_id = $_POST['package_id'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $user_id, $package_id, $amount, $status);
    $stmt->execute();
    header("Location: transactions.php");
    exit();
}

// === Edit Transaction (status update only) ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_transaction'])) {
    $id = $_POST['id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE transactions SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    header("Location: transactions.php");
    exit();
}

// === Delete Transaction ===
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM transactions WHERE id=$id");
    header("Location: transactions.php");
    exit();
}

// === Fetch Data ===
$transactions = $conn->query("
    SELECT t.id, u.username, p.name AS package, t.amount, t.status, t.created_at 
    FROM transactions t
    LEFT JOIN users u ON t.user_id = u.id
    LEFT JOIN packages p ON t.package_id = p.id
    ORDER BY t.created_at DESC
");

$users = $conn->query("SELECT id, username FROM users");
$packages = $conn->query("SELECT id, name FROM packages");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Transactions</title>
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
            <h2>💰 Manage Transactions</h2>

            <!-- Add Transaction -->
            <div class="card p-3 mb-4">
                <h5>Add New Transaction</h5>
                <form method="POST">
                    <div class="row">
                        <div class="col-md-3">
                            <select name="user_id" class="form-control" required>
                                <option value="">Select User</option>
                                <?php while ($u = $users->fetch_assoc()) { ?>
                                    <option value="<?= $u['id'] ?>"><?= $u['username'] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="package_id" class="form-control" required>
                                <option value="">Select Package</option>
                                <?php while ($p = $packages->fetch_assoc()) { ?>
                                    <option value="<?= $p['id'] ?>"><?= $p['name'] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount" required>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-control">
                                <option value="pending">Pending</option>
                                <option value="success">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="add_transaction" class="btn btn-success w-100">➕ Add</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="card p-3">
                <h5>All Transactions</h5>
                <table class="table table-striped">
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Package</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                    <?php while ($row = $transactions->fetch_assoc()) { ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= $row['username'] ?? 'N/A' ?></td>
                            <td><?= $row['package'] ?? 'N/A' ?></td>
                            <td><?= $row['amount'] ?></td>
                            <td>
                                <form method="POST" class="d-flex">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <select name="status" class="form-select form-select-sm me-2">
                                        <option value="pending" <?= $row['status']=='pending'?'selected':'' ?>>Pending</option>
                                        <option value="paid" <?= $row['status']=='paid'?'selected':'' ?>>Paid</option>
                                        <option value="expired" <?= $row['status']=='expired'?'selected':'' ?>>Expired</option>
                                    </select>
                                    <button type="submit" name="edit_transaction" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                            <td><?= $row['created_at'] ?></td>
                            <td>
                                <a href="transactions.php?delete=<?= $row['id'] ?>" 
                                   onclick="return confirm('Are you sure you want to delete this transaction?');"
                                   class="btn btn-danger btn-sm">🗑 Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
