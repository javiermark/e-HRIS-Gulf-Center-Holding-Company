<?php
require_once 'includes/db_connect.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';

    if ($newPassword === '') {
        $error_msg = "Please enter a new password.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM employees WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($employee_id);
            $stmt->fetch();

            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE employees SET password = ? WHERE id = ?");
            $update->bind_param("si", $hashedPassword, $employee_id);

            if ($update->execute()) {
                $success_msg = "Password changed successfully. Redirecting to login...";
            } else {
                $error_msg = "Something went wrong. Please try again.";
            }

            $update->close();
        } else {
            $error_msg = "No account found with that email.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Change Password</title>
  <link rel="stylesheet" href="assets/css/dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #1b3b86;
      height: 100vh;
      margin: 0;
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .reset-container {
      background: #ffffff;
      padding: 40px;
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
      width: 100%;
      max-width: 500px;
    }
    .btn-primary {
      background-color: #2563eb;
      border-color: #2563eb;
    }
    .btn-primary:hover {
      background-color: #1d4ed8;
      border-color: #1d4ed8;
    }
    .branding {
      position: absolute;
      top: 30px;
      left: 40px;
      color: white;
      font-weight: bold;
      font-size: 10px;
      display: flex;
      align-items: center;
    }
    .branding img {
      max-height: 60px;
      margin-right: 10px;
    }
  </style>
</head>
<body>
  <div class="branding">
    <img src="images/logo.png" alt="Logo">
    Gulf Center Holding Company
  </div>

  <div class="reset-container">
    <h4 class="mb-4 text-center">Change Password</h4>

    <?php if ($success_msg): ?>
      <div class="alert alert-success text-center" id="success-alert"><?= htmlspecialchars($success_msg) ?></div>
      <script>
        setTimeout(() => {
          window.location.href = "employee_login.php?reset=success";
        }, 3000);
      </script>
    <?php elseif ($error_msg): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" required placeholder="Enter your registered email">
      </div>
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" required placeholder="Enter new password">
      </div>
      <button type="submit" class="btn btn-primary w-100">Change Password</button>
    </form>
  </div>
</body>
</html>
