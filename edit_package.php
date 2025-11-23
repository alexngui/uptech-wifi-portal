<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
include 'db.php';

$id = $_GET['id'] ?? 0;

// Fetch package data
$package = $conn->query("SELECT * FROM packages WHERE id=$id")->fetch_assoc();

if (!$package) {
    echo "Package not found!";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $duration_value = $_POST['duration_value'];
    $duration_unit = $_POST['duration_unit'];
    $description = $_POST['description'];

    // Update package
    $stmt = $conn->prepare("UPDATE packages SET name=?, price=?, duration_value=?, duration_unit=?, description=? WHERE id=?");
    $stmt->bind_param("sdiisi", $name, $price, $duration_value, $duration_unit, $description, $id);

    if ($stmt->execute()) {
        header("Location: packages.php");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Package</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <h2>Edit Package</h2>
    <form method="post">
        <div class="mb-3">
            <label>Name:</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($package['name']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Price:</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= $package['price'] ?>" required>
        </div>
        <div class="row mb-3">
            <div class="col">
                <label>Duration Value:</label>
                <input type="number" name="duration_value" class="form-control" value="<?= $package['duration_value'] ?>" required>
            </div>
            <div class="col">
                <label>Duration Unit:</label>
                <select name="duration_unit" class="form-control" required>
                    <option value="minutes" <?= $package['duration_unit']=='minutes'?'selected':'' ?>>Minutes</option>
                    <option value="hours" <?= $package['duration_unit']=='hours'?'selected':'' ?>>Hours</option>
                    <option value="days" <?= $package['duration_unit']=='days'?'selected':'' ?>>Days</option>
                </select>
            </div>
        </div>
        <div class="mb-3">
            <label>Description:</label>
            <textarea name="description" class="form-control"><?= htmlspecialchars($package['description']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Update Package</button>
    </form>
    <br>
    <a href="packages.php">⬅ Back to Packages</a>
</body>
</html>
