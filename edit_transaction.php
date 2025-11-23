<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$id = $_GET['id'];

// Fetch current transaction
$transaction = $conn->query("SELECT * FROM transactions WHERE id=$id")->fetch_assoc();

// Fetch dropdowns
$users = $conn->query("SELECT id, username FROM users");
$packages = $conn->query("SELECT id, name FROM packages");

// Handle form submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_POST['user_id'];
    $package_id = $_POST['package_id'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    $sql = "UPDATE transactions 
            SET user_id='$user_id', package_id='$package_id', amount='$amount', status='$status', updated_at=NOW() 
            WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        header("Location: transactions.php");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Transaction</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Edit Transaction</h2>
    <form method="post" action="">
        <label>User:</label>
        <select name="user_id" required>
            <?php while ($row = $users->fetch_assoc()): ?>
                <option value="<?= $row['id'] ?>" <?= ($row['id'] == $transaction['user_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['username']) ?>
                </option>
            <?php endwhile; ?>
        </select><br><br>

        <label>Package:</label>
        <select name="package_id" required>
            <?php while ($row = $packages->fetch_assoc()): ?>
                <option value="<?= $row['id'] ?>" <?= ($row['id'] == $transaction['package_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['name']) ?>
                </option>
            <?php endwhile; ?>
        </select><br><br>

        <label>Amount:</label>
        <input type="number" step="0.01" name="amount" value="<?= $transaction['amount'] ?>" required><br><br>

        <label>Status:</label>
        <select name="status">
            <option value="pending" <?= ($transaction['status'] == 'pending') ? 'selected' : '' ?>>Pending</option>
            <option value="paid" <?= ($transaction['status'] == 'paid') ? 'selected' : '' ?>>Paid</option>
            <option value="expired" <?= ($transaction['status'] == 'expired') ? 'selected' : '' ?>>Expired</option>
        </select><br><br>

        <button type="submit">Update</button>
    </form>
    <br>
    <a href="transactions.php">⬅ Back to Transactions</a>
</body>
</html>
