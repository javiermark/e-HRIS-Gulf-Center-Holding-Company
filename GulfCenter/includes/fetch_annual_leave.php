<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

$employee_id = $_POST['employee_id'] ?? null;
$from_date = $_POST['from_date'] ?? null;
$to_date = $_POST['to_date'] ?? null;

if (!$employee_id || !$from_date || !$to_date) {
    echo json_encode(['success' => false]);
    exit;
}

// Fetch leave requests within date range for employee
$sql = "SELECT lt.leave_type, lr.created_at AS date, lr.start_date AS from_date, lr.end_date AS to_date
        FROM leave_requests lr
        LEFT JOIN leave_type lt ON lr.leave_type_id = lt.id
        WHERE lr.employee_id = ? AND lr.start_date >= ? AND lr.end_date <= ?
        ORDER BY lr.start_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('iss', $employee_id, $from_date, $to_date);
$stmt->execute();
$res = $stmt->get_result();

$records = [];
while ($row = $res->fetch_assoc()) {
    $records[] = [
        'leave_type' => $row['leave_type'],
        'date' => date('Y-m-d', strtotime($row['date'])),
        'from_date' => date('Y-m-d', strtotime($row['from_date'])),
        'to_date' => date('Y-m-d', strtotime($row['to_date']))
    ];
}

echo json_encode(['success' => true, 'records' => $records]);
