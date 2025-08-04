<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

$limit = 10;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$validStatuses = ['Pending', 'Approved', 'Declined'];
$statusFilter = in_array($status, $validStatuses);
$searchSql = $search ? "WHERE CONCAT(e.first_name, ' ', e.last_name) LIKE ?" : "WHERE 1";

// Handle approval/decline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resignation_id'], $_POST['action_type'])) {
    $resignationId = (int)$_POST['resignation_id'];
    $action = $_POST['action_type'];

    if (in_array($action, ['Approved', 'Declined'])) {
        $checkStmt = $conn->prepare("SELECT status FROM resignations WHERE id = ?");
        $checkStmt->bind_param("i", $resignationId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();

        if ($row && strtolower($row['status']) === 'pending') {
            $updateStmt = $conn->prepare("UPDATE resignations SET status = ? WHERE id = ?");
            $updateStmt->bind_param("si", $action, $resignationId);
            $updateStmt->execute();
        }
    }
}

// Count
$countSql = "
  SELECT COUNT(*) AS total 
  FROM resignations r
  JOIN employees e ON r.employee_id = e.id
  $searchSql" . ($statusFilter ? " AND LOWER(r.status) = LOWER(?)" : "");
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
  SELECT r.*, e.first_name, e.last_name, e.hire_date, e.designation_id, d.designation_name
  FROM resignations r
  JOIN employees e ON r.employee_id = e.id
  LEFT JOIN designation d ON e.designation_id = d.id
  $searchSql" . ($statusFilter ? " AND LOWER(r.status) = LOWER(?)" : "") . "
  ORDER BY r.id DESC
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

function formatStatus($status) {
    return match (strtolower($status)) {
        'approved' => '<span class="badge bg-success">Approved</span>',
        'declined' => '<span class="badge bg-danger">Declined</span>',
        default     => '<span class="badge bg-secondary">Pending</span>',
    };
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Resignation Management | GulfCenter</title>
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .pagination { justify-content: center; }
    .search-bar { max-width: 300px; }
    .input-group-sm input::-webkit-outer-spin-button,
    .input-group-sm input::-webkit-inner-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
  </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
  <h2 class="mb-0">Resignation Management</h2>

  <div class="d-flex justify-content-end align-items-center gap-2 mb-3">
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
      <a href="resignation_management.php" class="btn btn-outline-danger">Clear</a>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle text-center">
      <thead class="table-primary">
        <tr>
          <th>No.</th>
          <th>Employee Name</th>
          <th>Designation</th>
          <th>Date Hired</th>
          <th>Releaving Date</th>
          <th>Notice Period</th>
          <th>Status</th>
          <th>Tools</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = $offset + 1; ?>
        <?php while ($row = $result->fetch_assoc()): 
          $isEditable = strtolower($row['status']) === 'pending'; ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
            <td><?= htmlspecialchars($row['designation_name']) ?></td>
            <td><?= htmlspecialchars($row['hire_date']) ?></td>
            <td><?= htmlspecialchars($row['releaving_date']) ?></td>
            <td>
              <div class="input-group input-group-sm justify-content-center" style="width: 120px;">
                <button class="btn btn-outline-secondary btn-decrease" data-id="<?= $row['id'] ?>" <?= !$isEditable ? 'disabled' : '' ?>><i class="fa fa-minus"></i></button>
                <input type="number" class="form-control text-center notice-period-input" data-id="<?= $row['id'] ?>" value="<?= htmlspecialchars($row['notice_period']) ?>" min="0" <?= !$isEditable ? 'readonly' : '' ?>>
                <button class="btn btn-outline-secondary btn-increase" data-id="<?= $row['id'] ?>" <?= !$isEditable ? 'disabled' : '' ?>><i class="fa fa-plus"></i></button>
              </div>
            </td>
            <td><?= formatStatus($row['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-info view-resignation-btn" data-id="<?= $row['id'] ?>" data-bs-toggle="modal" data-bs-target="#resignationModal">View</button>
              <?php if ($isEditable): ?>
                <form method="POST" style="display:inline-block;">
                  <input type="hidden" name="resignation_id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="action_type" value="Approved">
                  <button type="submit" class="btn btn-sm btn-success">Approve</button>
                </form>
                <form method="POST" style="display:inline-block;">
                  <input type="hidden" name="resignation_id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="action_type" value="Declined">
                  <button type="submit" class="btn btn-sm btn-danger">Decline</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
        <?php if ($totalRows == 0): ?>
          <tr><td colspan="8" class="text-muted">No resignation requests found.</td></tr>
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
<div class="modal fade" id="resignationModal" tabindex="-1" aria-labelledby="resignationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Resignation Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="resignation-details-content">
        <div class="text-center text-muted">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {
  $('.view-resignation-btn').click(function () {
    const id = $(this).data('id');
    $('#resignation-details-content').html('<div class="text-center text-muted">Loading...</div>');
    $.post('includes/fetch_resignation_details.php', { id }, function (response) {
      $('#resignation-details-content').html(response);
    });
  });

  $('.btn-increase, .btn-decrease').click(function () {
    if ($(this).prop('disabled')) return;
    const input = $(this).siblings('input.notice-period-input');
    let value = parseInt(input.val()) || 0;
    value += $(this).hasClass('btn-increase') ? 1 : -1;
    if (value < 0) value = 0;
    input.val(value).trigger('change');
  });

  $('.notice-period-input').on('change', function () {
    if ($(this).prop('readonly')) return;
    const id = $(this).data('id');
    const value = Math.max(0, parseInt($(this).val()) || 0);
    $.post('includes/update_notice_period.php', { id, notice_period: value });
  });
});
</script>

</body>
</html>
