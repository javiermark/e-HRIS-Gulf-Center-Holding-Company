<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
include 'includes/employee_sidebar.php';

$employee_id = $_SESSION['employee_id'] ?? null;
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $employee_id) {
    $message = trim($_POST['message']);

    // Check if employee already requested
    $stmt = $conn->prepare("SELECT id FROM password_requests WHERE employee_id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $error_msg = "You already have a pending password reset request.";
    } else {
        $stmt->close();
        $insert = $conn->prepare("INSERT INTO password_requests (employee_id, message) VALUES (?, ?)");
        $insert->bind_param("is", $employee_id, $message);
        if ($insert->execute()) {
            $success_msg = "Your password reset request has been sent to the admin.";
        } else {
            $error_msg = "Something went wrong. Please try again.";
        }
        $insert->close();
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Change Password Request</title>
  <link rel="stylesheet" href="assets/css/dashboard.css">
  <link rel="stylesheet" href="css/dashboard.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <style>
    .main {
      margin-left: 250px;
      padding: 20px;
    }
    .card {
      padding: 30px;
      max-width: 600px;
      margin: auto;
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <!-- (already included via `employee_sidebar.php`) -->

  <!-- Main Content -->
  <div class="main">
    <h3>Request Password Reset</h3>

    <?php if ($success_msg): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
    <?php elseif ($error_msg): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <form method="post">
        <div class="mb-3">
          <label for="message" class="form-label">Message (optional)</label>
          <textarea name="message" class="form-control" rows="4" placeholder="You may include a reason or note for the admin..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send Reset Request</button>
      </form>
    </div>
  </div>

</body>
</html>
