<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$id = intval($_GET['id']);

$stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    header("Location: employees.php");
    exit();
} else {
    echo "<script>alert('Failed to delete employee.'); window.location='employees.php';</script>";
}
?>
