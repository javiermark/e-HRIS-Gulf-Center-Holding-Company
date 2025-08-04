<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
include 'includes/employee_sidebar.php';

$employee_id = $_SESSION['employee_id'];

// Update logic
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $contact_info = trim($_POST['contact_info']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);

    $stmt = $conn->prepare("UPDATE employees SET first_name = ?, last_name = ?, email = ?, contact_info = ?, birthdate = ?, gender = ?, address = ? WHERE id = ?");
    $stmt->bind_param("sssssssi", $first_name, $last_name, $email, $contact_info, $birthdate, $gender, $address, $employee_id);

    if ($stmt->execute()) {
        $success_msg = "Profile updated successfully.";
    }
}

// Re-fetch updated data
$stmt = $conn->prepare("
    SELECT employees.*, designation.designation_name 
    FROM employees 
    LEFT JOIN designation ON employees.designation_id = designation.id 
    WHERE employees.id = ?
");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Profile</title>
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
<div class="main">
  <div class="top-bar d-flex justify-content-between align-items-center">
    <h2>My Profile</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
  </div>

  <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show mx-3 mt-3" role="alert" id="success-alert">
      <?= $success_msg ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="employee-profile-card">
    <div class="row">
      <div class="col-md-4 text-center">
        <i class="fas fa-user-circle profile-icon mb-3"></i>
        <h5><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h5>
        <p class="text-muted"><?= htmlspecialchars($employee['designation_name']) ?></p>
        <span class="badge bg-success">Active</span>
      </div>
      <div class="col-md-8">
        <div class="row">
          <div class="col-sm-6">
            <p class="info-label">Employee ID</p>
            <p class="info-value">EMP<?= str_pad($employee['id'], 4, '0', STR_PAD_LEFT) ?></p>

            <p class="info-label">Email</p>
            <p class="info-value"><?= htmlspecialchars($employee['email']) ?></p>

            <p class="info-label">Contact Number</p>
            <p class="info-value"><?= htmlspecialchars($employee['contact_info']) ?></p>

            <p class="info-label">Leave Balance</p>
            <p class="info-value"><?= $employee['leave_balance'] ?></p>
          </div>
          <div class="col-sm-6">
            <p class="info-label">Birth Date</p>
            <p class="info-value"><?= htmlspecialchars($employee['birthdate']) ?></p>

            <p class="info-label">Gender</p>
            <p class="info-value"><?= htmlspecialchars($employee['gender']) ?></p>

            <p class="info-label">Address</p>
            <p class="info-value"><?= htmlspecialchars($employee['address']) ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit My Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body row g-3 px-4 py-2">
        <div class="col-md-6">
          <label class="form-label">First Name</label>
          <input type="text" name="first_name" class="form-control" required value="<?= htmlspecialchars($employee['first_name']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control" required value="<?= htmlspecialchars($employee['last_name']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($employee['email']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Contact Number</label>
          <input type="text" name="contact_info" class="form-control" value="<?= htmlspecialchars($employee['contact_info']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Birth Date</label>
          <input type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($employee['birthdate']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="Male" <?= $employee['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= $employee['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Other" <?= $employee['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control"><?= htmlspecialchars($employee['address']) ?></textarea>
        </div>
      </div>
      <div class="modal-footer px-4">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
  const successAlert = document.getElementById("success-alert");
  if (successAlert) {
    setTimeout(() => {
      const alert = bootstrap.Alert.getOrCreateInstance(successAlert);
      alert.close();
    }, 3000);
  }
</script>

</body>
</html>
