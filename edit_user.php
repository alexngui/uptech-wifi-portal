<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$id = $_GET['id'];
$user = $conn->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $role = $_POST['role'];

    $sql = "UPDATE users SET username='$username', role='$role' WHERE id=$id";

    if ($conn->query($sql) === TRUE) {
        header("Location: users.php");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>
</head>
<body>
    <h2>Edit User</h2>
    <form method="post">
        <label>Username:</label>
        <input type="text" name="username" value="<?= $user['username'] ?>"><br><br>

        <label>Role:</label>
        <select name="role">
            <option value="admin" <?= ($user['role']=='admin')?'selected':'' ?>>Admin</option>
            <option value="user" <?= ($user['role']=='user')?'selected':'' ?>>User</option>
        </select><br><br>

        <button type="submit">Update</button>
    </form>
    <br>
    <a href="users.php">⬅ Back to Users</a>
</body>
</html>
