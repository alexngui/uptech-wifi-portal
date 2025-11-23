<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $package_id = $_POST['package_id'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO transactions (user_id, package_id, amount, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $user_id, $package_id, $amount, $status);

    if ($stmt->execute()) {
        header("Location: transactions.php?success=1");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Transaction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">➕ Add New Transaction</h4>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-select" required>
                        <?php
                        $users = $conn->query("SELECT id, username FROM users");
                        while ($user = $users->fetch_assoc()) {
                            echo "<option value='{$user['id']}'>{$user['username']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Package</label>
                    <select name="package_id" class="form-select" required>
                        <?php
                        $packages = $conn->query("SELECT id, name FROM packages");
                        while ($package = $packages->fetch_assoc()) {
                            echo "<option value='{$package['id']}'>{$package['name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Amount</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="paid">Paid</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-success">✅ Save Transaction</button>
                <a href="transactions.php" class="btn btn-secondary">⬅ Back</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
