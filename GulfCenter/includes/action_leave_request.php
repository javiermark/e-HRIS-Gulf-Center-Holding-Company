<?php
require_once 'auth.php';
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_id'])) {
    $leave_id = intval($_POST['leave_id']);
    $approval_status = $_POST['approval_status'] ?? '';
    $remark = trim($_POST['hr_remark']);
    $now = date('Y-m-d H:i:s');

    if (!in_array($approval_status, ['approved', 'rejected'])) {
        header("Location: ../leave_management.php?error=Invalid+status");
        exit();
    }

    $stmt = $conn->prepare("
        UPDATE leave_requests
        SET status = ?, hr_remark = ?, hr_action_date = ?
        WHERE id = ?
    ");
    $stmt->bind_param("sssi", $approval_status, $remark, $now, $leave_id);
    $stmt->execute();

    header("Location: ../leave_management.php?success=1");
    exit();
}
?>