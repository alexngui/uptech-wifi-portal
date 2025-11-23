<?php
session_start();
include 'db.php';

// Protect admin page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle Add Package
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_package'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $duration_value = intval($_POST['duration_value']);
    $duration_unit = $_POST['duration_unit'];
    $description = $_POST['description'] ?? '';

    $stmt = $conn->prepare("INSERT INTO packages (name, price, duration_value, duration_unit, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sidss", $name, $price, $duration_value, $duration_unit, $description);
    $stmt->execute();
    $stmt->close();

    header("Location: packages.php");
    exit();
}

// Handle Delete Package
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM packages WHERE id=$id");
    header("Location: packages.php");
    exit();
}

// Fetch packages
$packages = $conn->query("SELECT * FROM packages ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Packages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { height: 100vh; background: #343a40; color: white; padding-top: 20px; }
        .sidebar a { color: white; display: block; padding: 10px; text-decoration: none; }
        .sidebar a:hover { background: #495057; }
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
            <h2>📦 Manage Packages</h2>

            <!-- Add Package Form -->
            <div class="card p-3 mb-4">
                <h5>Add New Package</h5>
                <form method="POST">
                    <div class="row mb-2">
                        <div class="col-md-3">
                            <input type="text" name="name" class="form-control" placeholder="Package Name" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="Price" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="duration_value" class="form-control" placeholder="Duration Value" required>
                        </div>
                        <div class="col-md-3">
                            <select name="duration_unit" class="form-control" required>
                                <option value="minutes">Minutes</option>
                                <option value="hours">Hours</option>
                                <option value="days">Days</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="add_package" class="btn btn-success w-100">➕ Add</button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mt-2">
                            <textarea name="description" class="form-control" placeholder="Description (optional)"></textarea>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Packages Table -->
            <table class="table table-striped">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Duration</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
                <?php while ($row = $packages->fetch_assoc()) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= number_format($row['price'], 2) ?></td>
                        <td><?= $row['duration_value'] . ' ' . ucfirst($row['duration_unit']) ?></td>
                        <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                        <td>
                            <a href="edit_package.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">✏ Edit</a>
                            <a href="packages.php?delete=<?= $row['id'] ?>" 
                               onclick="return confirm('Are you sure you want to delete this package?');"
                               class="btn btn-danger btn-sm">🗑 Delete</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
    </div>
</div>
</body>
</html>
