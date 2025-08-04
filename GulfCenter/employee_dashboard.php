<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
include 'includes/employee_sidebar.php';

$employee_id = $_SESSION['employee_id'] ?? null;

$employee = [
    'first_name' => '',
    'last_name' => '',
    'profile_picture' => 'assets/img/profile.png'
];

$leave_counts = [
    'Pending' => 0,
    'Approved' => 0,
    'Rejected' => 0
];

if ($employee_id) {
    $stmt = $conn->prepare("SELECT first_name, last_name, profile_photo FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $employee_data = $result->fetch_assoc();
        $employee['first_name'] = $employee_data['first_name'];
        $employee['last_name'] = $employee_data['last_name'];

        if (!empty($employee_data['profile_photo']) && file_exists('uploads/avatar/' . $employee_data['profile_photo'])) {
            $employee['profile_picture'] = 'uploads/avatar/' . $employee_data['profile_photo'];
        }
    }
    $stmt->close();

    // Fetch real-time leave counts
    $status_query = $conn->prepare("SELECT status, COUNT(*) as total FROM leave_requests WHERE employee_id = ? GROUP BY status");
    $status_query->bind_param("i", $employee_id);
    $status_query->execute();
    $status_result = $status_query->get_result();

    while ($row = $status_result->fetch_assoc()) {
        $status = ucfirst(strtolower($row['status']));
        if ($status === 'Declined') $status = 'Rejected';
        if (isset($leave_counts[$status])) {
            $leave_counts[$status] = $row['total'];
        }
    }

    $status_query->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Employee Dashboard</title>
  <link rel="stylesheet" href="assets/css/dashboard.css">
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
  <div class="main">
    <div class="top-bar">
      <h2>Welcome, <?= htmlspecialchars($employee['first_name']) ?>!</h2>
    </div>

    <div class="stats">
      <div class="card blue">
        <i class="fas fa-calendar-check"></i>
        <h4>Pending Leaves</h4>
        <p><?= $leave_counts['Pending'] ?></p>
      </div>
      <div class="card green">
        <i class="fas fa-check-circle"></i>
        <h4>Approved Leaves</h4>
        <p><?= $leave_counts['Approved'] ?></p>
      </div>
      <div class="card red">
        <i class="fas fa-times-circle"></i>
        <h4>Rejected Leaves</h4>
        <p><?= $leave_counts['Rejected'] ?></p>
      </div>
    </div>
  </div>

</body>
</html>
