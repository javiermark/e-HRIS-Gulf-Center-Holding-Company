<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
include 'includes/employee_sidebar.php';

$employee_id = $_SESSION['employee_id'] ?? null;
$alert = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['releaving_date'], $_POST['notice_period'], $_POST['reason'])) {
    $releaving_date = $_POST['releaving_date'];
    $notice_period = $_POST['notice_period'];
    $reason = $_POST['reason'];

    $stmt = $conn->prepare("INSERT INTO resignations (employee_id, releaving_date, notice_period, reason, status, created_at) VALUES (?, ?, ?, ?, 'Pending', NOW())");
    $stmt->bind_param("isis", $employee_id, $releaving_date, $notice_period, $reason);
    if ($stmt->execute()) {
        $alert = "<div class='alert alert-success'>Resignation request submitted successfully.</div>";
    } else {
        $alert = "<div class='alert alert-danger'>Something went wrong. Please try again.</div>";
    }
    $stmt->close();
}

// Fetch employee resignations
$stmt = $conn->prepare("SELECT * FROM resignations WHERE employee_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$resignations = $stmt->get_result();

function formatStatus($status) {
    return match (strtolower($status)) {
        'approved' => '<span class="badge bg-success">Approved</span>',
        'declined' => '<span class="badge bg-danger">Declined</span>',
        default     => '<span class="badge bg-secondary">Pending</span>',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Resignation Request</title>
  <link rel="stylesheet" href="assets/css/dashboard.css">
  <link rel="stylesheet" href="css/dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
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
      position: fixed;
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
      padding: 30px;
    }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div>
    <div class="profile text-center">
      <i class="fas fa-user-circle fa-5x" style="color: #fff;"></i>
      <h3 class="mt-2"><?= htmlspecialchars($_SESSION['first_name'] ?? '') . ' ' . htmlspecialchars($_SESSION['last_name'] ?? '') ?></h3>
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
<main class="main">
  <div class="container mt-4">
    <h2 class="mb-3 d-flex justify-content-between align-items-center">
      Submit Resignation Request
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#resignationModal">
        <i class="fas fa-plus"></i> New Request
      </button>
    </h2>

    <?= $alert ?>

    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-primary">
          <tr>
            <th>No.</th>
            <th>Releaving Date</th>
            <th>Notice Period</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Submitted On</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; ?>
          <?php while ($row = $resignations->fetch_assoc()): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($row['releaving_date']) ?></td>
              <td><?= htmlspecialchars($row['notice_period']) ?> days</td>
              <td><?= htmlspecialchars($row['reason']) ?></td>
              <td><?= formatStatus($row['status']) ?></td>
              <td><?= date('F j, Y', strtotime($row['created_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
          <?php if ($resignations->num_rows === 0): ?>
            <tr><td colspan="6" class="text-muted">No resignation requests submitted yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- Modal -->
<div class="modal fade" id="resignationModal" tabindex="-1" aria-labelledby="resignationModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="resignationModalLabel">New Resignation Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
            <label for="releaving_date" class="form-label">Releaving Date</label>
            <input type="date" name="releaving_date" id="releaving_date" class="form-control" required>
          </div>
          <div class="mb-3">
            <label for="notice_period" class="form-label">Notice Period (days)</label>
            <input type="number" name="notice_period" id="notice_period" class="form-control" required min="1">
          </div>
          <div class="mb-3">
            <label for="reason" class="form-label">Reason</label>
            <textarea name="reason" id="reason" class="form-control" rows="3" required></textarea>
          </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Submit Resignation</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
