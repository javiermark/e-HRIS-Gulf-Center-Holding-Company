<?php
session_start();

// Allow access if either admin or employee is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['employee_id'])) {
    header("Location: index.php"); // or redirect to employee_login.php if needed
    exit();
}
?>
