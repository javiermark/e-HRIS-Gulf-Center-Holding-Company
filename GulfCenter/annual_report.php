<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

// Search setup
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchSql = $search ? "WHERE CONCAT(first_name, ' ', last_name) LIKE ?" : "";

$employees = [];
if ($search) {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, hire_date, designation_id FROM employees $searchSql ORDER BY first_name");
    $like = "%$search%";
    $stmt->bind_param("s", $like);
} else {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, hire_date, designation_id FROM employees ORDER BY first_name");
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $employees[] = $row;
}

// Fetch designations for display
$designationMap = [];
$desigRes = $conn->query("SELECT id, designation_name FROM designation");
while ($d = $desigRes->fetch_assoc()) {
    $designationMap[$d['id']] = $d['designation_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Annual Leave Tracker | GulfCenter</title>
  <link rel="stylesheet" href="css/dashboard.css" />
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    main.main {
      margin-left: 250px;
      max-width: calc(100% - 250px);
      padding-left: 1rem;
      padding-right: 1rem;
      text-align: left;
      box-sizing: border-box;
    }

    @media print {
  body * {
    visibility: hidden !important;
  }

  #reportSection,
  #reportSection * {
    visibility: visible !important;
  }

  #reportSection {
    position: absolute !important;
    top: 0;
    left: 0;
    width: 100% !important;
    margin: 0;
    padding: 0;
    z-index: 9999 !important;
    background: white;
  }

  .modal-content {
    border: none !important;
    box-shadow: none !important;
  }

  .modal-dialog {
    max-width: 100% !important;
    margin: 0 !important;
  }

  .modal-header,
  .modal-footer,
  .btn,
  .modal-backdrop {
    display: none !important;
  }
}

  </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main container py-3">
  <h2>Annual Leave Tracker</h2>

  <!-- Search bar -->
  <div id="filterSection" class="mb-3">
    <form method="GET" class="d-flex gap-2 align-items-center">
      <input type="text" name="search" class="form-control" placeholder="Search employee by name..." value="<?= htmlspecialchars($search) ?>" />
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search): ?>
        <a href="annual_report.php" class="btn btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Employee list -->
  <div id="employeeList" class="mb-4">
    <h4>Employees</h4>
    <?php if (empty($employees)): ?>
      <p class="text-muted">No employees found.</p>
    <?php else: ?>
      <ul class="list-group">
        <?php foreach ($employees as $emp): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>
            <button class="btn btn-sm btn-info viewReportBtn" data-id="<?= $emp['id'] ?>"
                    data-name="<?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?>"
                    data-designation="<?= htmlspecialchars($designationMap[$emp['designation_id']] ?? 'N/A') ?>"
                    data-hired="<?= htmlspecialchars($emp['hire_date']) ?>">
              View Report
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</main>

<!-- Modal for Leave Report -->
<div id="reportSection" class="modal fade" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Leave Report</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">

       <form id="dateRangeForm" class="row g-3 align-items-end justify-content-between mb-3">
  <div class="col-md-4">
    <label for="fromDate" class="form-label">From</label>
    <input type="date" id="fromDate" name="from" class="form-control" required />
  </div>
  <div class="col-md-4">
    <label for="toDate" class="form-label">To</label>
    <input type="date" id="toDate" name="to" class="form-control" required />
  </div>
  <div class="col-md-4 text-end">
    <button type="submit" class="btn btn-primary mt-4">Load Report</button>
  </div>
</form>


        <div id="printArea" class="border p-3" style="background:#fff;">
          <h2 class="text-center mb-4">Annual Leave Tracker</h2>
          <div id="employeeInfo" class="mb-3"></div>
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>No.</th>
                <th>Leave Type</th>
                <th>Date</th>
                <th>From</th>
                <th>To</th>
              </tr>
            </thead>
            <tbody id="leaveRecords"></tbody>
          </table>
        </div>

        <button id="printButton" class="btn btn-success mt-3">Print PDF</button>

      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(function() {
  let selectedEmployee = null;

  $('.viewReportBtn').click(function() {
    selectedEmployee = {
      id: $(this).data('id'),
      name: $(this).data('name'),
      designation: $(this).data('designation'),
      hired: $(this).data('hired')
    };

    $('#employeeInfo').html('');
    $('#leaveRecords').html('');
    $('#fromDate, #toDate').val('');

    const reportModal = new bootstrap.Modal(document.getElementById('reportSection'));
    reportModal.show();
  });

  $('#dateRangeForm').submit(function(e) {
    e.preventDefault();
    if (!selectedEmployee) return alert('Select an employee first.');

    let from = $('#fromDate').val();
    let to = $('#toDate').val();
    if (!from || !to || from > to) {
      return alert('Please select a valid date range.');
    }

    $('#employeeInfo').html(`
      <p><strong>Name:</strong> ${selectedEmployee.name}</p>
      <p><strong>Designation:</strong> ${selectedEmployee.designation}</p>
      <p><strong>Date Hired:</strong> ${selectedEmployee.hired}</p>
      <p><strong>Date Range:</strong> ${from} to ${to}</p>
    `);

    $.ajax({
      url: 'includes/fetch_annual_leave.php',
      method: 'POST',
      data: {
        employee_id: selectedEmployee.id,
        from_date: from,
        to_date: to
      },
      dataType: 'json',
      success: function(data) {
        let rows = '';
        if (data.success) {
          data.records.forEach((rec, idx) => {
            rows += `
              <tr>
                <td>${idx + 1}</td>
                <td>${rec.leave_type}</td>
                <td>${rec.date}</td>
                <td>${rec.from_date}</td>
                <td>${rec.to_date}</td>
              </tr>
            `;
          });
          if (rows === '') {
            rows = '<tr><td colspan="5" class="text-center">No leave records found for this period.</td></tr>';
          }
        } else {
          rows = '<tr><td colspan="5" class="text-center">Error fetching records.</td></tr>';
        }
        $('#leaveRecords').html(rows);
      },
      error: function() {
        alert('Failed to fetch leave records.');
      }
    });
  });

  $('#printButton').click(function() {
    window.print();
  });
});
</script>

</body>
</html>
