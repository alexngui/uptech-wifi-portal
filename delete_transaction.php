<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

$id = $_GET['id'];

$sql = "DELETE FROM transactions WHERE id=$id";

if ($conn->query($sql) === TRUE) {
    header("Location: transactions.php");
    exit();
} else {
    echo "Error deleting record: " . $conn->error;
}
?>
