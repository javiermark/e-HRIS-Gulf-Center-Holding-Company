<?php
if (!isset($_SESSION)) session_start();
require_once 'db_connect.php';

$employee_id = $_SESSION['employee_id'] ?? null;

$employee = [
    'first_name' => '',
    'last_name' => '',
    'profile_photo' => 'assets/avatar-placeholder.png'
];

if ($employee_id) {
    $stmt = $conn->prepare("SELECT first_name, last_name, profile_photo FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($result) {
        $employee['first_name'] = $result['first_name'];
        $employee['last_name'] = $result['last_name'];
        $employee['profile_photo'] = (!empty($result['profile_photo']) && file_exists("uploads/avatars/" . $result['profile_photo']))
            ? "uploads/avatars/" . $result['profile_photo']
            : 'assets/avatar-placeholder.png';
    }
}
?>
