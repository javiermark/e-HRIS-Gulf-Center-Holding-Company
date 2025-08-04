<?php
session_start();
require_once 'includes/db_connect.php';

$designationQuery = $conn->query("SELECT id, designation_name FROM designation");
$designations = $designationQuery->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first = $_POST['first_name'];
    $last = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $designation = $_POST['designation'];
    $leaveBalance = 10;

    $check = $conn->prepare("SELECT id FROM employees WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();
    if ($result->num_rows > 0) {
        $_SESSION['error'] = "Email already registered.";
        header("Location: employee_register.php");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, email, password, designation_id, leave_balance) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssii", $first, $last, $email, $password, $designation, $leaveBalance);
    $stmt->execute();

    $_SESSION['employee_id'] = $stmt->insert_id;
    $_SESSION['employee_name'] = $first . ' ' . $last;

    header("Location: employee_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Registration</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="branding">
        <img src="images/logo.png" alt="Logo">
        Gulf Center Holding Company
    </div>

    <div class="login-container">
        <h2>Register as Employee</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="first_name" placeholder="First Name" required>
            <input type="text" name="last_name" placeholder="Last Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <select name="designation" required>
                <option value="" disabled selected>Select Designation</option>
                <?php foreach ($designations as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Register</button>
            <p><a href="employee_login.php">Already have an account? Login</a></p>
        </form>
    </div>
</body>
</html>
