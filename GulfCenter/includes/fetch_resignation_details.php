<?php
require_once 'auth.php';
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $resignationId = (int) $_POST['id'];

    $sql = "
        SELECT 
            r.*, 
            e.first_name, e.last_name, e.email, e.hire_date, 
            t.designation_name 
        FROM resignations r
        JOIN employees e ON r.employee_id = e.id
        LEFT JOIN title t ON e.designation_id = t.id
        WHERE r.id = ?
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $resignationId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($resignation = $result->fetch_assoc()) {
        ?>

        <div>
            <p><strong>Employee Name:</strong> <?= htmlspecialchars($resignation['first_name'] . ' ' . $resignation['last_name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($resignation['email']) ?></p>
            <p><strong>Designation:</strong> <?= htmlspecialchars($resignation['designation_name'] ?? 'N/A') ?></p>
            <p><strong>Date Hired:</strong> <?= htmlspecialchars($resignation['hire_date']) ?></p>
            <p><strong>Releaving Date:</strong> <?= htmlspecialchars($resignation['releaving_date']) ?></p>
            <p><strong>Notice Period:</strong> <?= htmlspecialchars($resignation['notice_period']) ?> days</p>
            <p><strong>Status:</strong> <?= htmlspecialchars($resignation['status']) ?></p>
            <p><strong>Reason:</strong><br><?= nl2br(htmlspecialchars($resignation['reason'])) ?></p>
        </div>

        <?php
    } else {
        echo "<div class='text-danger'>Resignation request not found.</div>";
    }
} else {
    echo "<div class='text-danger'>Invalid request.</div>";
}
?>
