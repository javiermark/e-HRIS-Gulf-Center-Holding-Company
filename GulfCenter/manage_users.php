<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

// Pagination & Search
$limit = 10;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$searchSql = $search ? "WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?" : "";

// Count total users
$countSql = "SELECT COUNT(*) AS total FROM employees $searchSql";
$countStmt = $conn->prepare($countSql);
if ($search) {
    $like = "%$search%";
    $countStmt->bind_param("sss", $like, $like, $like);
}
$countStmt->execute();
$totalRows = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// Fetch users
$sql = "SELECT id, first_name, last_name, email, password FROM employees $searchSql ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search) {
    $stmt->bind_param("sssii", $like, $like, $like, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$users = $stmt->get_result();

// Fetch password reset requests
$requestSql = "
  SELECT pr.id AS request_id, pr.message, pr.status, pr.requested_at,
         e.id AS employee_id, e.first_name, e.last_name, e.email
  FROM password_requests pr
  JOIN employees e ON pr.employee_id = e.id
  WHERE pr.status = 'Pending'
  ORDER BY pr.requested_at DESC
";
$requests = $conn->query($requestSql);

// Handle direct reset
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset_password'])) {
        $userId = $_POST['user_id'];
        $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE employees SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $newPassword, $userId);
        $stmt->execute();
        header("Location: manage_users.php?reset=1");
        exit;
    }

    // Handle password reset request
    if (isset($_POST['resolve_request'])) {
        $requestId = $_POST['request_id'];
        $employeeId = $_POST['employee_id'];
        $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE employees SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $newPassword, $employeeId);
        $stmt->execute();

        $update = $conn->prepare("UPDATE password_requests SET status = 'Resolved' WHERE id = ?");
        $update->bind_param("i", $requestId);
        $update->execute();

        header("Location: manage_users.php?reset=1");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users | GulfCenter</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .pagination { justify-content: center; }
    .search-bar { max-width: 300px; }
  </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
  <h2 class="mb-0">Manage Users</h2>

  <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
    <form method="GET" class="d-flex" style="max-width: 300px;">
      <input type="text" name="search" class="form-control me-2" placeholder="Search user..." value="<?= htmlspecialchars($search ?? '') ?>">
      <button type="submit" class="btn btn-outline-primary">Search</button>
    </form>

    <?php if (!empty($_GET['search'])): ?>
      <a href="manage_users.php" class="btn btn-outline-secondary">Back</a>
    <?php endif; ?>
  </div>

  <?php if (isset($_GET['reset'])): ?>
    <div class="alert alert-success" id="resetAlert">Password successfully reset!</div>
  <?php endif; ?>

  <?php if ($requests && $requests->num_rows > 0): ?>
    <h4 class="mt-4">Password Reset Requests</h4>
    <div class="table-responsive mb-4">
      <table class="table table-bordered text-center align-middle">
        <thead class="table-warning">
          <tr>
            <th>#</th>
            <th>Employee Name</th>
            <th>Email</th>
            <th>Message</th>
            <th>Requested At</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($req = $requests->fetch_assoc()): ?>
            <tr>
              <td><?= $req['request_id'] ?></td>
              <td><?= htmlspecialchars($req['first_name'] . ' ' . $req['last_name']) ?></td>
              <td><?= htmlspecialchars($req['email']) ?></td>
              <td><?= nl2br(htmlspecialchars($req['message'])) ?></td>
              <td><?= date("M d, Y h:i A", strtotime($req['requested_at'])) ?></td>
              <td>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#resolveRequestModal<?= $req['request_id'] ?>">
                  Set New Password
                </button>
              </td>
            </tr>

            <!-- Reset Request Modal -->
            <div class="modal fade" id="resolveRequestModal<?= $req['request_id'] ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form method="POST">
                    <input type="hidden" name="resolve_request" value="1">
                    <input type="hidden" name="request_id" value="<?= $req['request_id'] ?>">
                    <input type="hidden" name="employee_id" value="<?= $req['employee_id'] ?>">
                    <div class="modal-header">
                      <h5 class="modal-title">Reset Password for <?= htmlspecialchars($req['first_name']) ?></h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-3">
                        <label for="new_password_req<?= $req['request_id'] ?>" class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="submit" class="btn btn-success">Update Password</button>
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle text-center">
      <thead class="table-primary">
        <tr>
          <th>#</th>
          <th>Full Name</th>
          <th>Email</th>
          <th>Hashed Password</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $users->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td style="max-width: 250px; word-break: break-all;"><?= htmlspecialchars($row['password']) ?></td>
            <td>
              <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#resetPasswordModal<?= $row['id'] ?>">Reset Password</button>
            </td>
          </tr>

          <!-- Reset Password Modal -->
          <div class="modal fade" id="resetPasswordModal<?= $row['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
              <div class="modal-content">
                <form method="POST">
                  <input type="hidden" name="reset_password" value="1">
                  <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                  <div class="modal-header">
                    <h5 class="modal-title">Reset Password for <?= htmlspecialchars($row['first_name']) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <label class="form-label">New Password</label>
                      <input type="password" name="new_password" class="form-control" required>
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Update Password</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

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
