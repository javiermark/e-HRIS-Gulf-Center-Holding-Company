<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$id = intval($_GET['id']);
$employee = $conn->query("SELECT * FROM employees WHERE id = $id")->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $designation = $_POST['designation'];
    $leave_balance = $_POST['leave_balance'];

    $stmt = $conn->prepare("UPDATE employees SET name=?, email=?, designation=?, leave_balance=? WHERE id=?");
    $stmt->bind_param("sssii", $name, $email, $designation, $leave_balance, $id);
    if ($stmt->execute()) {
        header("Location: employees.php");
        exit();
    } else {
        $error = "Update failed.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Employee | GulfCenter</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'includes/sidebar.php'; ?>
<main class="main">
    <div class="top-bar d-flex justify-content-between align-items-center">
        <h2>Edit Employee</h2>
        <a href="employees.php" class="btn btn-secondary">Back</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="post" class="mt-4">
        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($employee['name']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($employee['email']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="designation" class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" value="<?= htmlspecialchars($employee['designation']) ?>">
        </div>
        <div class="mb-3">
            <label for="leave_balance" class="form-label">Leave Balance</label>
            <input type="number" name="leave_balance" class="form-control" min="0" value="<?= $employee['leave_balance'] ?>">
        </div>
        <button type="submit" class="btn btn-primary">Update</button>
    </form>
</main>
</body>
</html>
