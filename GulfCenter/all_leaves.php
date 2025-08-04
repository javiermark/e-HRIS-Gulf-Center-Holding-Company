<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$alert = "";
$filter = $_GET['filter'] ?? 'all';

// Handle Approve/Decline actions
if (isset($_POST['action_type']) && isset($_POST['leave_id'])) {
    $leaveId = $_POST['leave_id'];
    $action = $_POST['action_type'];

    if (in_array($action, ['Approved', 'Declined'])) {
        $stmt = $conn->prepare("UPDATE leave_requests SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $leaveId);
        $stmt->execute();
        $alert = "Leave request has been {$action}.";
    }
}

// SQL query
if ($filter === 'pending') {
    $sql = "SELECT lr.*, e.first_name, e.last_name, e.email 
            FROM leave_requests lr 
            JOIN employees e ON lr.employee_id = e.id
            WHERE lr.status = 'Pending'
            ORDER BY lr.id DESC";
} else {
    $sql = "SELECT lr.*, e.first_name, e.last_name, e.email 
            FROM leave_requests lr 
            JOIN employees e ON lr.employee_id = e.id
            ORDER BY lr.id DESC";
}
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Leaves</title>
    <link rel="stylesheet" href="assets/css/all_leaves.css">
    <style>
        .btn {
            background: #007bff;
            color: white;
            padding: 6px 14px;
            border: none;
            border-radius: 4px;
            margin-bottom: 10px;
            cursor: pointer;
        }
        .btn:hover {
            background: #0056b3;
        }
        .top-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<div class="main-content">
    <div class="tab-header">
        <a href="leave_settings.php">Leave Settings</a>
        <a href="leave_recall.php">Leave Recall</a>
        <a href="leave_history.php">Leave History</a>
        <a class="active" href="all_leaves.php">All Leaves</a>
    </div>

    <div class="content-wrapper">
        <?php if ($alert): ?>
            <div class="alert success"><?= $alert ?></div>
        <?php endif; ?>

        <div class="top-actions">
            <h2><?= $filter === 'pending' ? 'Pending Leave Requests' : 'All Leave Requests' ?></h2>
            <?php if ($filter === 'pending'): ?>
                <a href="all_leaves.php" class="btn">Back to All</a>
            <?php else: ?>
                <a href="all_leaves.php?filter=pending" class="btn">View Pending Leaves</a>
            <?php endif; ?>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Email</th>
                    <th>Leave Type</th>
                    <th>Date From</th>
                    <th>Date To</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['leave_type']) ?></td>
                            <td><?= htmlspecialchars($row['start_date']) ?></td>
                            <td><?= htmlspecialchars($row['end_date']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td>
                                <div class="dropdown">
                                    <button class="dropbtn">Actions</button>
                                    <div class="dropdown-content">
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="leave_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action_type" value="Approved">
                                            <button type="submit">Approve</button>
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="leave_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action_type" value="Declined">
                                            <button type="submit">Decline</button>
                                        </form>
                                        <button onclick="openModal(<?= htmlspecialchars(json_encode($row)) ?>)">View Details</button>
                                        <button onclick="alert('Extension feature not implemented')">Extension</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No leave requests found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="viewDetailsModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>Leave Request Details</h3>
        <p><strong>Employee:</strong> <span id="modal_name"></span></p>
        <p><strong>Email:</strong> <span id="modal_email"></span></p>
        <p><strong>Leave Type:</strong> <span id="modal_type"></span></p>
        <p><strong>Date From:</strong> <span id="modal_from"></span></p>
        <p><strong>Date To:</strong> <span id="modal_to"></span></p>
        <p><strong>Status:</strong> <span id="modal_status"></span></p>
        <p><strong>Reason:</strong> <span id="modal_reason"></span></p>
    </div>
</div>

<script>
function openModal(data) {
    document.getElementById("modal_name").textContent = data.first_name + " " + data.last_name;
    document.getElementById("modal_email").textContent = data.email;
    document.getElementById("modal_type").textContent = data.leave_type;
    document.getElementById("modal_from").textContent = data.start_date;
    document.getElementById("modal_to").textContent = data.end_date;
    document.getElementById("modal_status").textContent = data.status;
    document.getElementById("modal_reason").textContent = data.reason;

    document.getElementById("viewDetailsModal").style.display = "block";
}

function closeModal() {
    document.getElementById("viewDetailsModal").style.display = "none";
}
</script>
</body>
</html>
