<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$employee_id = $_SESSION['employee_id'] ?? null;

// Check and fetch employee name from DB if not already in session
if ($employee_id && (!isset($_SESSION['first_name']) || !isset($_SESSION['last_name']))) {
    $stmt = $conn->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $stmt->bind_result($first_name, $last_name);
    if ($stmt->fetch()) {
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
    }
    $stmt->close();
}

// Use session values for name
$first_name = $_SESSION['first_name'] ?? '';
$last_name = $_SESSION['last_name'] ?? '';

// Optional: profile image logic (if used elsewhere)
$stmt = $conn->prepare("SELECT photo FROM employees WHERE id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
$photo_path = (!empty($employee['photo']) && file_exists($employee['photo']))
    ? $employee['photo']
    : 'assets/img/profile.png';
?>

<!-- Sidebar -->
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
    margin: 5px 0;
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
</style>

<div class="sidebar">
  <div>
    <div class="profile">
      <i class="fas fa-user-circle fa-5x" style="color: #fff;"></i>
      <h3 class="mt-2"><?= htmlspecialchars($first_name . ' ' . $last_name) ?></h3>
      <p>Employee</p>
    </div>
    <ul>
      <li><a href="employee_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
      <li <?= basename($_SERVER['PHP_SELF']) === 'my_profile.php' ? 'class="active"' : '' ?>><a href="my_profile.php"><i class="fas fa-user"></i> My Profile</a></li>
      <li <?= basename($_SERVER['PHP_SELF']) === 'leave_request.php' ? 'class="active"' : '' ?>><a href="leave_request.php"><i class="fas fa-paper-plane"></i> Leave Request</a></li>
      <li <?= basename($_SERVER['PHP_SELF']) === 'resignation_request.php' ? 'class="active"' : '' ?>><a href="resignation_request.php"><i class="fas fa-user-times"></i> Resignation Request</a></li>
      <li><a href="change_password.php"><i class="fas fa-key"></i> Change Password</a></li>
    </ul>
  </div>
  <div class="logout-container">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>
