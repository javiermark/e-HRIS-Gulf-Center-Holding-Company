<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login | Gulf Center Holding</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="branding">
        <img src="images/logo.png" alt="Logo">
        Gulf Center Holding Company
    </div>

    <!-- Top-right link to employee login -->
    <div class="top-right-link">
        <a href="employee_login.php">Login as Employee</a>
    </div>

    <div class="login-container">
        <h2>Login</h2>
        <p>Login to your account.</p>

        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>

        <form method="post" action="login_process.php">
            <label for="email">E-mail Address</label>
            <input type="email" id="email" name="email" placeholder="Enter email" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter password" required>

            <div class="form-footer">
                <label><input type="checkbox" name="remember"> Remember me</label>
            </div>

            <button type="submit">Sign In</button>
        </form>
    </div>
</body>
</html>
