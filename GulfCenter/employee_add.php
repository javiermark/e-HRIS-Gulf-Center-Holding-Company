<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$success_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first = $_POST['first_name'];
    $last = $_POST['last_name'];
    $address = $_POST['address'];
    $birthdate = $_POST['birthdate'];
    $contact = $_POST['contact_info'];
    $gender = $_POST['gender'];
    $designation = $_POST['designation'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $hired = $_POST['date_hired'];
    $photo = '';


    $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, address, birthdate, contact_info, gender, designation, email, password, date_hired, photo, leave_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("sssssssssss", $first, $last, $address, $birthdate, $contact, $gender, $designation, $email, $password, $hired, $photo);
    $stmt->execute();

    $success_message = "Employee successfully added!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Employee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .modal-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #fff;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            border-radius: 8px;
        }
        .form-label {
            font-weight: 600;
        }
        .form-section {
            margin-bottom: 15px;
        }
    </style>
</head>
<body class="bg-light">

<div class="modal-container">
    <h4 class="mb-4">Add Employee</h4>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?= $success_message ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row form-section">
            <div class="col-md-6">
                <label class="form-label">Firstname</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Lastname</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2" required></textarea>
        </div>

        <div class="row form-section">
            <div class="col-md-4">
                <label class="form-label">Birthdate</label>
                <input type="date" name="birthdate" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Contact Info</label>
                <input type="text" name="contact_info" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select" required>
                    <option value="">-- Select --</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
        </div>

        <div class="row form-section">
            <div class="col-md-4">
                <label class="form-label">Designation</label>
                <select name="designation" class="form-select" required>
                    <option value="">-- Select --</option>
                    <option value="Teacher">Teacher</option>
                    <option value="Admin Staff">Admin Staff</option>
                    <option value="Programmer">Programmer</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
        </div>

        <div class="row form-section">
            <div class="col-md-6">
                <label class="form-label">Date Hired</label>
                <input type="date" name="date_hired" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Photo</label>
                <input type="file" name="photo" class="form-control">
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <a href="employees.php" class="btn btn-secondary me-2">Back</a>
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </form>
</div>

</body>
</html>
