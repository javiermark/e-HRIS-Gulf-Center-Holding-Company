<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: employees.php");
    exit();
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("
    SELECT employees.*, designation.designation_name 
    FROM employees 
    LEFT JOIN designation ON employees.designation_id = designation.id 
    WHERE employees.id = ?
");
$stmt->bind_param("i", $id);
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
    <title>View Employee | GulfCenter</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .employee-profile-card {
            max-width: 900px;
            margin: 30px auto;
            padding: 25px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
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
        .section-title {
            font-weight: 600;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
    <div class="top-bar d-flex justify-content-between align-items-center">
        <h2>View Employee</h2>
        <a href="employees.php" class="btn btn-secondary">Back</a>
    </div>

    <div class="employee-profile-card">
        <div class="row">
            <!-- Avatar & Basic Info -->
            <div class="col-md-4 text-center">
                <!-- Make sure Boxicons CSS is loaded -->
<i class='bx bx-user-circle' style="font-size: 120px; color: #007bff;"></i>
                <h5><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h5>
                <p class="text-muted"><?= htmlspecialchars($employee['designation_name']) ?></p>

                <span class="badge bg-success">Active</span>
            </div>

            <!-- Detailed Info -->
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
</main>

</body>
</html>
