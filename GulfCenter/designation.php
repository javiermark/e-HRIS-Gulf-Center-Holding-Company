<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$alert = "";

// Add Designation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_designation'])) {
    $name = trim($_POST['designation_name']);
    $description = trim($_POST['description']);
    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO designation (designation_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $description);
        $stmt->execute();
        $alert = "added";
    }
}

// Delete Designation
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM designation WHERE id = $id");
    header("Location: designation.php");
    exit();
}

// Pagination & Search Setup
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$countSql = "SELECT COUNT(*) as total FROM designation";
$filterSql = "";
$params = [];
$types = "";

if (!empty($search)) {
    $filterSql = " WHERE designation_name LIKE ? OR description LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types = "ss";
}

$countStmt = $conn->prepare($countSql . $filterSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalResult = $countStmt->get_result()->fetch_assoc();
$totalRows = $totalResult['total'];
$totalPages = ceil($totalRows / $limit);

$sql = "SELECT * FROM designation" . $filterSql . " ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Designation Management</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .fade-out {
            transition: opacity 0.6s ease-out;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
        }

        .btn + .btn {
            margin-left: 5px;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        .modal .form-control {
            font-size: 14px;
        }

        .modal .modal-title {
            font-size: 18px;
        }

        .modal .btn {
            font-size: 14px;
        }

        #alertBox {
            transition: opacity 0.6s ease-out;
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<main class="main">
    <h2 class="mb-0">Designations</h2>

    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">+ Add Designation</button>

        <div class="d-flex" style="gap: 0.5rem; max-width: 100%;">
            <form method="GET" class="d-flex" style="max-width: 300px;">
                <input type="text" name="search" class="form-control me-2" placeholder="Search designation..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-outline-primary">Search</button>
            </form>

            <?php if (!empty($_GET['search'])): ?>
                <a href="designation.php" class="btn btn-outline-secondary">Back</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($alert): ?>
        <div id="alertWrapper">
            <div class="alert alert-success show" id="alertBox">
                Designation <?= $alert ?> successfully!
            </div>
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-hover align-middle">
        <thead class="table-light">
        <tr>
            <th style="width: 60px;">#</th>
            <th>Designation Name</th>
            <th>Description</th>
            <th style="width: 120px;">Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['designation_name']) ?></td>
                <td><?= htmlspecialchars($row['description']) ?></td>
                <td>
                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-danger btn-sm">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <nav>
        <ul class="pagination justify-content-end">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</main>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Designation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Designation Name</label>
                    <input type="text" name="designation_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_designation" class="btn btn-primary">Add</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    setTimeout(() => {
        const alertBox = document.getElementById('alertBox');
        if (alertBox) {
            alertBox.classList.remove('show');
            alertBox.style.opacity = '0';

            setTimeout(() => {
                const wrapper = document.getElementById('alertWrapper');
                if (wrapper) wrapper.remove();
            }, 600);
        }
    }, 3000);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
