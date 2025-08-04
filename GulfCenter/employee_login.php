<?php
session_start();
require_once 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM employees WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $employee = $result->fetch_assoc();

        if (password_verify($password, $employee['password'])) {
            $_SESSION['employee_id'] = $employee['id'];
            $_SESSION['employee_name'] = $employee['first_name'] . ' ' . $employee['last_name'];
            $_SESSION['employee_email'] = $employee['email'];

            header("Location: employee_dashboard.php");
            exit();
        }
    }

    $_SESSION['error'] = "Invalid email or password.";
    header("Location: employee_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Login | Gulf Center Holding</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="branding">
        <img src="images/logo.png" alt="Logo">
        Gulf Center Holding Company
    </div>

    <div class="login-container">
        <h2>Login</h2>
        <p>Login to your account.</p>

        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>

        <form method="post">
            <label for="email">E-mail Address</label>
            <input type="email" id="email" name="email" placeholder="Enter email" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>

            <div class="form-footer">
                <label><input type="checkbox" name="remember"> Remember me</label>
                <a href="change_password_request.php">Reset Password?</a>
            </div>

            <button type="submit">Sign In</button>
            <p><a href="employee_register.php">Don't have an account? Register</a></p>
        </form>
    </div>
</body>
</html>
