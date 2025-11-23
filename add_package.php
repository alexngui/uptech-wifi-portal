<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $duration_value = $_POST['duration_value'];
    $duration_unit = $_POST['duration_unit'];
    $description = $_POST['description'];

    // Prepared statement for security
    $stmt = $conn->prepare("INSERT INTO packages (name, price, duration_value, duration_unit, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sdis", $name, $price, $duration_value, $duration_unit, $description);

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
    <title>Add Package</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <h2>Add Package</h2>
    <form method="post">
        <div class="mb-3">
            <label>Name:</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Price:</label>
            <input type="number" step="0.01" name="price" class="form-control" required>
        </div>

        <div class="mb-3 row">
            <div class="col">
                <label>Duration Value:</label>
                <input type="number" name="duration_value" class="form-control" required>
            </div>
            <div class="col">
                <label>Duration Unit:</label>
                <select name="duration_unit" class="form-control" required>
                    <option value="minutes">Minutes</option>
                    <option value="hours">Hours</option>
                    <option value="days">Days</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label>Description:</label>
            <textarea name="description" class="form-control"></textarea>
        </div>

        <button type="submit" class="btn btn-success">Save</button>
    </form>
    <br>
    <a href="packages.php">⬅ Back to Packages</a>
</body>
</html>
