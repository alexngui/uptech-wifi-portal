<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$id = $_GET['id'];

$sql = "DELETE FROM packages WHERE id=$id";

if ($conn->query($sql) === TRUE) {
    header("Location: packages.php");
    exit();
} else {
    echo "Error deleting record: " . $conn->error;
}
?>
