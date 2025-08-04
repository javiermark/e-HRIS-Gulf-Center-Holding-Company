<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$editMode = false;
$editEmployee = null;

// Pagination + Search Setup
$limit = 10;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchSql = $search ? "WHERE employees.first_name LIKE ? OR employees.last_name LIKE ? OR employees.email LIKE ?" : "";

// Count total for pagination
$countSql = "SELECT COUNT(*) AS total FROM employees $searchSql";
$countStmt = $conn->prepare($countSql);
if ($search) {
    $like = "%$search%";
    $countStmt->bind_param("sss", $like, $like, $like);
}
$countStmt->execute();
$totalRows = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// Fetch paginated data with JOIN on designation
$sql = "SELECT employees.*, designation.designation_name 
        FROM employees 
        LEFT JOIN designation ON employees.designation_id = designation.id 
        $searchSql 
        ORDER BY employees.id DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search) {
    $stmt->bind_param("sssii", $like, $like, $like, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Add Employee
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_employee'])) {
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
    $leaveBalance = (int) $_POST['leave_balance'];

    $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, address, birthdate, contact_info, gender, designation_id, email, password, hire_date, leave_balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssi", $first, $last, $address, $birthdate, $contact, $gender, $designation, $email, $password, $hired, $leaveBalance);
    $stmt->execute();

    header("Location: employees.php?success=1");
    exit;
}

// Edit Mode
if (isset($_GET['edit'])) {
    $editMode = true;
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editEmployee = $stmt->get_result()->fetch_assoc();
}

// Update Submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['edit_employee'])) {
    $id = $_POST['id'];
    $first = $_POST['first_name'];
    $last = $_POST['last_name'];
    $address = $_POST['address'];
    $birthdate = $_POST['birthdate'];
    $contact = $_POST['contact_info'];
    $gender = $_POST['gender'];
    $designation = $_POST['designation'];
    $email = $_POST['email'];
    $hired = $_POST['date_hired'];
    $leaveBalance = (int) $_POST['leave_balance'];

    $stmt = $conn->prepare("UPDATE employees SET first_name=?, last_name=?, address=?, birthdate=?, contact_info=?, gender=?, designation_id=?, email=?, hire_date=?, leave_balance=? WHERE id=?");
    $stmt->bind_param("ssssssssiii", $first, $last, $address, $birthdate, $contact, $gender, $designation, $email, $hired, $leaveBalance, $id);
    $stmt->execute();

    header("Location: employees.php?updated=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Employees | GulfCenter</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .pagination { justify-content: center; }
    .search-bar { max-width: 300px; }
  </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
<h2 class="mb-0">Employees</h2>

<div class="d-flex justify-content-between align-items-center mt-2 mb-3">
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">+ Add Employee</button>

  <div class="d-flex" style="gap: 0.5rem;">
    <form method="GET" class="d-flex" style="max-width: 300px;">
      <input type="text" name="search" class="form-control me-2" placeholder="Search employee..." value="<?= htmlspecialchars($search ?? '') ?>">
      <button type="submit" class="btn btn-outline-primary">Search</button>
    </form>
    <?php if (!empty($_GET['search'])): ?>
      <a href="employees.php" class="btn btn-outline-secondary">Back</a>
    <?php endif; ?>
  </div>
</div>

<?php if (isset($_GET['success'])): ?>
  <div class="alert alert-success" id="successAlert">Employee successfully added!</div>
<?php elseif (isset($_GET['updated'])): ?>
  <div class="alert alert-info" id="updateAlert">Employee successfully updated!</div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table table-bordered table-hover align-middle text-center">
    <thead class="table-primary">
      <tr>
        <th>#</th>
        <th>Name</th>
        <th>Email</th>
        <th>Designation</th>
        <th>Leave Balance</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['designation_name']) ?></td>
          <td><?= $row['leave_balance'] ?></td>
          <td>
            <a href="employee_view.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info">View</a>
            <a href="employees.php?edit=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
            <a href="delete_employee.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<nav>
  <ul class="pagination">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <li class="page-item <?= $i == $page ? 'active' : '' ?>">
        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
  </ul>
</nav>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="add_employee" value="1">
        <div class="modal-header">
          <h5 class="modal-title">Add New Employee</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row g-3">
          <?php
          $designationResult = $conn->query("SELECT id, designation_name FROM designation");
          $designations = [];
          while ($row = $designationResult->fetch_assoc()) {
              $designations[] = $row;
          }

          include 'includes/employee_form_fields.php';
          ?>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Employee Modal -->
<?php if ($editMode && $editEmployee): ?>
  <div class="modal fade show" style="display:block; background:rgba(0,0,0,0.5);" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form method="POST">
          <input type="hidden" name="edit_employee" value="1">
          <input type="hidden" name="id" value="<?= $editEmployee['id'] ?>">
          <div class="modal-header">
            <h5 class="modal-title">Edit Employee</h5>
            <a href="employees.php" class="btn-close"></a>
          </div>
          <div class="modal-body row g-3">
            <?php
            $designationResult = $conn->query("SELECT id, designation_name FROM designation");
            $designations = [];
            while ($row = $designationResult->fetch_assoc()) {
                $designations[] = $row;
            }

            include 'includes/employee_form_fields.php';
            ?>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-warning">Update</button>
            <a href="employees.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>
</main>

<script>
  window.addEventListener('DOMContentLoaded', () => {
    const alert = document.querySelector('.alert');
    if (alert) {
      setTimeout(() => {
        alert.remove();
        if (history.replaceState) {
          const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
          history.replaceState({}, document.title, cleanUrl);
        }
      }, 3000);
    }
  });
</script>

</body>
</html>
