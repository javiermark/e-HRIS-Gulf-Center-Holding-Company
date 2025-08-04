<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$success = '';
$update = '';
$delete = '';
$error = '';

// Add Leave Type
if (isset($_POST['add_leave_type'])) {
    $leave_type = $_POST['leave_type'];
    $description = $_POST['description'];
    $stmt = $conn->prepare("INSERT INTO leave_type (leave_type, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $leave_type, $description);
    if ($stmt->execute()) $success = "Leave type added successfully.";
    else $error = "Error adding leave type.";
    $stmt->close();
}

// Update Leave Type
if (isset($_POST['update_leave_type'])) {
    $id = $_POST['edit_id'];
    $leave_type = $_POST['leave_type'];
    $description = $_POST['description'];
    $stmt = $conn->prepare("UPDATE leave_type SET leave_type=?, description=? WHERE id=?");
    $stmt->bind_param("ssi", $leave_type, $description, $id);
    if ($stmt->execute()) $update = "Leave type updated successfully.";
    else $error = "Error updating leave type.";
    $stmt->close();
}

// Delete Leave Type
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM leave_types WHERE id=?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) $delete = "Leave type deleted successfully.";
    else $error = "Error deleting leave type.";
    $stmt->close();
}
// Pagination
$limit = 5;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = $search ? "WHERE leave_type LIKE ? OR description LIKE ?" : "";

// Count total for pagination
if ($search) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM leave_type WHERE leave_type LIKE ? OR description LIKE ?");
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
} else {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM leave_type");
}
$stmt->execute();
$stmt->bind_result($total);
$stmt->fetch();
$stmt->close();

$pages = ceil($total / $limit);

// Fetch data
if ($search) {
    $stmt = $conn->prepare("SELECT * FROM leave_type WHERE leave_type LIKE ? OR description LIKE ? ORDER BY id DESC LIMIT ?, ?");
    $like = "%$search%";
    $stmt->bind_param("ssii", $like, $like, $start, $limit);
} else {
    $stmt = $conn->prepare("SELECT * FROM leave_type ORDER BY id DESC LIMIT ?, ?");
    $stmt->bind_param("ii", $start, $limit);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leave Types | GulfCenter</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table td, .table th {
            vertical-align: middle;
        }
        .modal .form-label {
            font-weight: 500;
        }
        .alert {
            transition: opacity 0.5s ease;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<main class="main">
    <h2 class="mb-0">Leave Type</h2>

    <!-- Top Controls -->
    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
        <!-- Left: Add Leave -->
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLeaveTypeModal">Add Leave Type</button>

        <!-- Right: Search + Conditional Back -->
        <form method="GET" class="d-flex align-items-center" role="search" style="gap: 10px;">
            <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width: 250px;">
            <?php if (!empty($search)): ?>
                <a href="leave_type.php" class="btn btn-secondary">Back</a>
            <?php endif; ?>
            <button class="btn btn-outline-primary">Search</button>
        </form>
    </div>

   <!-- Alerts -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success" id="successAlert"><?= $success ?></div>
<?php endif; ?>

<?php if (!empty($update)): ?>
    <div class="alert alert-info" id="updateAlert"><?= $update ?></div>
<?php endif; ?>

<?php if (!empty($delete)): ?>
    <div class="alert alert-warning" id="deleteAlert"><?= $delete ?></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger" id="errorAlert"><?= $error ?></div>
<?php endif; ?>


    <!-- Table -->
    <div class="table-responsive">
        <table class="table table-bordered bg-white shadow-sm">
            <thead class="table-light">
                <tr>
                    <th>No.</th>
                    <th>Leave Type</th>
                    <th>Description</th>
                    <th>Date Created</th>
                    <th>Tools</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = $start + 1; while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['leave_type']) ?></td>
                    <td><?= htmlspecialchars($row['description']) ?></td>
                    <td><?= htmlspecialchars($row['date_created']) ?></td>
                    <td>
                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-success">Edit</a>
                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure to delete?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Previous</a></li>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Add Modal -->
    <?php include 'includes/modal_add_leave_type.php'; ?>

    <!-- Edit Modal -->
    <?php if (isset($_GET['edit'])):
        $edit_id = intval($_GET['edit']);
        $edit_data = $conn->query("SELECT * FROM leave_type WHERE id = $edit_id")->fetch_assoc();
        include 'includes/modal_edit_leave_type.php'; ?>
        <script>
            document.addEventListener("DOMContentLoaded", () => {
                const editModal = new bootstrap.Modal(document.getElementById('editLeaveTypeModal'));
                editModal.show();
                history.replaceState({}, document.title, "leave_type.php");
            });
        </script>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  setTimeout(() => {
    const alert = document.querySelector('.alert');
    if (alert) {
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }
  }, 3000);
</script>
</body>
</html>
