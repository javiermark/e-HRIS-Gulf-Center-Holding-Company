<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['resignation_id'], $_POST['notice_period'])) {

    $resignationId = (int)$_POST['resignation_id'];
    $noticePeriod = max(0, (int)$_POST['notice_period']);

    $stmt = $conn->prepare("SELECT status FROM resignations WHERE id = ?");
    $stmt->bind_param("i", $resignationId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result && strtolower($result['status']) === 'pending') {
        $update = $conn->prepare("UPDATE resignations SET notice_period = ? WHERE id = ?");
        $update->bind_param("ii", $noticePeriod, $resignationId);
        $update->execute();
        http_response_code(200);
        echo "ok";
    } else {
        http_response_code(200); // Still 200, but handled by JS as locked
        echo "locked";
    }
} else {
    http_response_code(400); // Bad request
}
?>
