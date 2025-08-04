<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$employee_id = $_SESSION['employee_id'] ?? null;

// Fetch employee info
$employee = ['first_name' => '', 'last_name' => ''];
if ($employee_id) {
    $stmt = $conn->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $stmt->bind_result($employee['first_name'], $employee['last_name']);
    $stmt->fetch();
    $stmt->close();
}

// Helper function
function formatStatus($status) {
    return match (strtolower($status)) {
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        default    => '<span class="badge bg-secondary">Pending</span>',
    };
}

// Fetch leave balance
$leaveBalance = 0;
$stmt = $conn->prepare("SELECT leave_balance FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$stmt->bind_result($leaveBalance);
$stmt->fetch();
$stmt->close();

// Submit request
$successMessage = "";
$errorMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $leave_type_id = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = trim($_POST['reason']);

    if ($leave_type_id && $start_date && $end_date && $reason) {
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);

        if ($end < $start) {
            $errorMessage = "End date cannot be before start date.";
        } else {
            $daysRequested = $start->diff($end)->days + 1;

            if ($daysRequested > $leaveBalance) {
                $errorMessage = "Insufficient leave balance. You have $leaveBalance day(s) left.";
            } else {
                $stmt = $conn->prepare("INSERT INTO leave_requests (employee_id, leave_type_id, start_date, end_date, reason, status, created_at) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
                $stmt->bind_param("iisss", $employee_id, $leave_type_id, $start_date, $end_date, $reason);
                if ($stmt->execute()) {
                    $stmt->close();

                    $stmt = $conn->prepare("UPDATE employees SET leave_balance = leave_balance - ? WHERE id = ?");
                    $stmt->bind_param("ii", $daysRequested, $employee_id);
                    $stmt->execute();
                    $stmt->close();

                    $leaveBalance -= $daysRequested;
                    $successMessage = "Leave request submitted. $daysRequested day(s) deducted.";
                } else {
                    $errorMessage = "Failed to submit request.";
                }
            }
        }
    } else {
        $errorMessage = "Please fill in all fields.";
    }
}

// Fetch dropdown options
$leaveTypes = [];
$result = $conn->query("SELECT id, leave_type FROM leave_type");
while ($row = $result->fetch_assoc()) {
    $leaveTypes[] = $row;
}

// Fetch request history
$stmt = $conn->prepare("
    SELECT lr.*, lt.leave_type 
    FROM leave_requests lr 
    LEFT JOIN leave_type lt ON lr.leave_type_id = lt.id 
    WHERE lr.employee_id = ? 
    ORDER BY lr.created_at DESC
");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$leaveHistory = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Leave Request</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    .sidebar {
      background-color: #0f0f99ff;
      color: white;
      min-height: 100vh;
      width: 250px;
      padding: 20px 0;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .sidebar .profile {
      padding: 10px 20px;
      text-align: center;
    }

    .sidebar .profile h3,
    .sidebar .profile p {
      color: white;
    }

    .sidebar ul {
      list-style: none;
      padding-left: 0;
      margin: 0;
    }

    .sidebar ul li {
      padding: 12px 20px;
    }

    .sidebar ul li a {
      text-decoration: none;
      color: white;
      display: block;
    }

    .sidebar ul li a:hover {
      color: #dcdcdc;
    }

    .logout-container {
      padding: 20px;
      text-align: center;
    }

    .logout-btn {
      color: white;
      text-decoration: none;
      font-weight: bold;
    }

    .logout-btn:hover {
      color: #dcdcdc;
    }

    .main {
      margin-left: 250px;
      padding: 20px;
    }

    .employee-profile-card {
      max-width: 900px;
      margin: 30px auto;
      padding: 25px;
      background-color: #fff;
      border-radius: 12px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    .profile-icon {
      font-size: 6rem;
      color: #007bff;
    }

    .info-label {
      font-weight: bold;
      color: #555;
      margin-bottom: 3px;
      font-size: 14px;
    }

    .info-value {
      margin-bottom: 15px;
      font-size: 15px;
    }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div>
    <div class="profile text-center">
      <i class="fas fa-user-circle fa-5x" style="color: #fff;"></i>
      <h3 class="mt-2"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h3>
      <p class="mt-1">Employee</p>
    </div>
    <ul>
      <li><a href="employee_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
      <li><a href="my_profile.php"><i class="fas fa-user"></i> My Profile</a></li>
      <li><a href="leave_request.php"><i class="fas fa-paper-plane"></i> Leave Request</a></li>
      <li><a href="resignation_request.php"><i class="fas fa-user-times"></i> Resignation Request</a></li>
      <li><a href="change_password.php"><i class="fas fa-key"></i> Change Password</a></li>
    </ul>
  </div>
  <div class="logout-container">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>

<!-- Main Content -->
<div class="main p-4">
  <h2 class="mb-4">Leave Request</h2>

  <?php if ($successMessage): ?>
    <div class="alert alert-success fade-alert" id="success-alert"><?= htmlspecialchars($successMessage) ?></div>
  <?php elseif ($errorMessage): ?>
    <div class="alert alert-danger fade-alert" id="error-alert"><?= htmlspecialchars($errorMessage) ?></div>
  <?php endif; ?>

  <button type="button" class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#leaveRequestModal">
    + New Leave Request
  </button>

  <div class="mb-3">
    <span class="badge bg-primary">Available Leave Balance: <?= $leaveBalance ?> day(s)</span>
  </div>

  <!-- Modal -->
  <div class="modal fade" id="leaveRequestModal" tabindex="-1" aria-labelledby="leaveRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form method="POST">
          <div class="modal-header">
            <h5 class="modal-title" id="leaveRequestModalLabel">Submit Leave Request</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Available Leave Balance</label>
              <input type="text" class="form-control" value="<?= $leaveBalance ?>" readonly>
            </div>
            <div class="row mb-3">
              <div class="col-md-4">
                <label class="form-label">Leave Type</label>
                <select name="leave_type" class="form-select" required>
                  <option value="">Select Leave Type</option>
                  <?php foreach ($leaveTypes as $type): ?>
                    <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['leave_type']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" required>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Reason</label>
              <textarea name="reason" class="form-control" rows="3" required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="submit_request" class="btn btn-primary">Submit Request</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Table -->
  <h4>My Leave Requests</h4>
  <table class="table table-bordered table-striped mt-3">
    <thead>
      <tr>
        <th>Leave Type</th>
        <th>Start</th>
        <th>End</th>
        <th>Reason</th>
        <th>Submitted</th>
        <th>HR Remark</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $leaveHistory->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['leave_type']) ?></td>
          <td><?= htmlspecialchars($row['start_date']) ?></td>
          <td><?= htmlspecialchars($row['end_date']) ?></td>
          <td><?= htmlspecialchars($row['reason']) ?></td>
          <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
          <td><?= htmlspecialchars($row['hr_remark'] ?? '-') ?></td>
          <td><?= formatStatus($row['status']) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
  window.addEventListener('DOMContentLoaded', () => {
    const alerts = document.querySelectorAll('.fade-alert');
    alerts.forEach(alert => {
      setTimeout(() => {
        alert.classList.add('hide');
        alert.addEventListener('transitionend', () => alert.remove());
      }, 3000);
    });
  });
</script>

</body>
</html>
