<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';

// Real-time counts
$total_employees = $conn->query("SELECT COUNT(*) as total FROM employees")->fetch_assoc()['total'];

$leave_type_result = $conn->query("SELECT COUNT(*) as total FROM leave_type");
$total_leave_types = $leave_type_result ? $leave_type_result->fetch_assoc()['total'] : 0;

$leave_requests_result = $conn->query("SELECT COUNT(*) as total FROM leave_requests");
$total_leaves = $leave_requests_result ? $leave_requests_result->fetch_assoc()['total'] : 0;

$pending_leaves_result = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending'");
$pending_leaves = $pending_leaves_result ? $pending_leaves_result->fetch_assoc()['total'] : 0;

// Leave status breakdown
$approved_leaves = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Approved'")->fetch_assoc()['total'];
$rejected_leaves = $conn->query("SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Rejected'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | GulfCenter</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<main class="main">
    <div class="top-bar d-flex justify-content-between align-items-center">
        <h2>Dashboard</h2>
    </div>

    <!-- Stats Cards -->
    <div class="stats">
        <div class="card blue">
            <i class='bx bx-user'></i>
            <h2><?= $total_employees ?></h2>
            <p>Total Employees</p>
        </div>
        <div class="card green">
            <i class='bx bx-category'></i>
            <h2><?= $total_leave_types ?></h2>
            <p>Leave Types</p>
        </div>
        <div class="card pink">
            <i class='bx bx-file'></i>
            <h2><?= $total_leaves ?></h2>
            <p>All Leave Requests</p>
        </div>
        <div class="card red">
            <i class='bx bx-time'></i>
            <h2><?= $pending_leaves ?></h2>
            <p>Pending Leaves</p>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row mt-5 px-4">
        <div class="col-md-6 mb-4">
            <div class="card p-3">
                <h5 class="mb-3">System Overview</h5>
                <canvas id="barChart"></canvas>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card p-3">
                <h5 class="mb-3">Leave Request Status</h5>
                <canvas id="pieChart"></canvas>
            </div>
        </div>
    </div>
</main>

<script>
    // Bar Chart
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: ['Employees', 'Leave Types', 'Leave Requests', 'Pending Leaves'],
            datasets: [{
                label: 'Total',
                data: [<?= $total_employees ?>, <?= $total_leave_types ?>, <?= $total_leaves ?>, <?= $pending_leaves ?>],
                backgroundColor: ['#3498db', '#2ecc71', '#e91e63', '#e74c3c']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });

    // Pie Chart
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: ['Pending', 'Approved', 'Rejected'],
            datasets: [{
                data: [<?= $pending_leaves ?>, <?= $approved_leaves ?>, <?= $rejected_leaves ?>],
                backgroundColor: ['#f1c40f', '#2ecc71', '#e74c3c']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
</script>

</body>
</html>
