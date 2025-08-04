<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$limit = 10;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$validStatuses = ['Pending', 'Approved', 'Rejected'];
$statusFilter = in_array($status, $validStatuses);
$searchSql = $search ? "WHERE CONCAT(e.first_name, ' ', e.last_name) LIKE ?" : "WHERE 1";

// Count total rows
$countSql = "
  SELECT COUNT(*) AS total 
  FROM leave_requests lr
  JOIN employees e ON lr.employee_id = e.id
  $searchSql" . ($statusFilter ? " AND LOWER(lr.status) = LOWER(?)" : "");
$countStmt = $conn->prepare($countSql);
if ($search && $statusFilter) {
    $like = "%$search%";
    $countStmt->bind_param("ss", $like, $status);
} elseif ($search) {
    $like = "%$search%";
    $countStmt->bind_param("s", $like);
} elseif ($statusFilter) {
    $countStmt->bind_param("s", $status);
}
$countStmt->execute();
$totalRows = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// Main query
$sql = "
  SELECT 
    lr.*, e.first_name, e.last_name, e.leave_balance,
    lt.leave_type AS type_name
  FROM leave_requests lr
  JOIN employees e ON lr.employee_id = e.id
  LEFT JOIN leave_type lt ON lr.leave_type_id = lt.id
  $searchSql" . ($statusFilter ? " AND LOWER(lr.status) = LOWER(?)" : "") . "
  ORDER BY lr.id DESC
  LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search && $statusFilter) {
    $stmt->bind_param("ssii", $like, $status, $limit, $offset);
} elseif ($search) {
    $stmt->bind_param("sii", $like, $limit, $offset);
} elseif ($statusFilter) {
    $stmt->bind_param("sii", $status, $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<?php
function formatStatus($status) {
    return match (strtolower($status)) {
        'approved' => '<span class="badge bg-success">Approved</span>',
        'rejected' => '<span class="badge bg-danger">Rejected</span>',
        default    => '<span class="badge bg-secondary">Pending</span>',
    };
}




?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Leave Management | GulfCenter</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .pagination { justify-content: center; }
    .search-bar { max-width: 300px; }
  </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
  <h2 class="mb-0">Leave Management</h2>

  <div class="d-flex justify-content-end align-items-center gap-2 mb-3">
    <?php if (empty($search) && empty($status)): ?>
      <a href="leave_management.php" class="btn btn-outline-secondary" title="Refresh">
        <i class="fas fa-sync-alt"></i>
      </a>
    <?php endif; ?>

    <!-- Search Form -->
    <form method="GET" class="d-flex align-items-center" style="gap: 0.5rem;">
      <input type="text" name="search" class="form-control" placeholder="Search employee..." value="<?= htmlspecialchars($search) ?>">
      <select name="status" class="form-select" onchange="this.form.submit()">
        <option value="">All Status</option>
        <?php foreach ($validStatuses as $s): ?>
          <option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline-primary">Search</button>
    </form>

    <?php if (!empty($search) || !empty($status)): ?>
      <a href="leave_management.php" class="btn btn-outline-danger">Back</a>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle text-center">
      <thead class="table-primary">
        <tr>
          <th>No.</th>
          <th>Employee Name</th>
          <th>Leave Type</th>
          <th>Posting Date</th>
          <th>Available Balance</th>
          <th>Status</th>
          <th>Tools</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = $offset + 1; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
            <td><?= htmlspecialchars($row['type_name'] ?? 'N/A') ?></td>
            <td><?= date("Y-m-d", strtotime($row['created_at'])) ?></td>
            <td><?= (int)$row['leave_balance'] ?> day(s)</td>
            <td><?= formatStatus($row['status']);
 ?></td>


            <td>
              <button class="btn btn-sm btn-info view-leave-btn" data-id="<?= $row['id'] ?>" data-bs-toggle="modal" data-bs-target="#leaveModal">View</button>
            </td>
          </tr>
        <?php endwhile; ?>
        <?php if ($totalRows == 0): ?>
          <tr><td colspan="7" class="text-muted">No leave records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <nav>
    <ul class="pagination">
      <?php
        $statusParam = $status ? '&status=' . urlencode($status) : '';
        for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) . $statusParam ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</main>

<!-- Modal -->
<div class="modal fade" id="leaveModal" tabindex="-1" aria-labelledby="leaveModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Leave Request Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="leave-details-content">
        <div class="text-center text-muted">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
  $(document).ready(function () {
    $('.view-leave-btn').click(function () {
      const leaveId = $(this).data('id');
      $('#leave-details-content').html('<div class="text-center text-muted">Loading...</div>');
      $.post('includes/fetch_leave_details.php', { leave_id: leaveId }, function (response) {
        $('#leave-details-content').html(response);
      });
    });
  });
</script>

</body>
</html>