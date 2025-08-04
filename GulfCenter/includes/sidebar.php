<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<aside class="sidebar" style="padding: 0; margin: 0; background-color: #0f0f99ff; color: #fff;">
  <!-- Logo + Company Name -->
  <div style="display: flex; align-items: center; padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
    <img src="images/logo.png" alt="Logo" style="width: 50px; height: 50px; margin-left: -5px; object-fit: contain;">
    <span style="margin-left: 5px; font-size: 15px; font-weight: 600; letter-spacing: 0.5px; text-transform: uppercase;">
      Gulf Center Company
    </span>
  </div>

  <!-- Admin Icon -->
  <div style="text-align: center; padding: 12px 0;">
    <i class='bx bx-user-circle' style="font-size: 36px; color: #fff;"></i>
    <h4 style="margin: 5px 0 0; font-size: 13px; font-weight: 500;">ADMIN</h4>
  </div>

  <ul class="nav-links">
    <li><a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"><i class='bx bx-home-alt'></i><span>Dashboard</span></a></li>
    <li><a href="employees.php" class="<?= $currentPage === 'employees.php' ? 'active' : '' ?>"><i class='bx bx-group'></i><span>Employees</span></a></li>
    <li><a href="designation.php" class="<?= $currentPage === 'designation.php' ? 'active' : '' ?>"><i class='bx bx-briefcase-alt'></i><span>Designation</span></a></li>
    <li><a href="leave_type.php" class="<?= $currentPage === 'leave_type.php' ? 'active' : '' ?>"><i class='bx bx-list-check'></i><span>Leave Type</span></a></li>

    <!-- Leave Management Dropdown -->
    <li class="nav-item has-submenu">
      <a href="#" class="nav-link submenu-toggle <?= in_array($currentPage, ['leave_management.php']) ? 'active' : '' ?>">
        <i class='bx bx-calendar-event'></i>
        <span>Leave Management</span>
        <i class='bx bx-chevron-down toggle-arrow' style="margin-left:auto;"></i>
      </a>
      <ul class="submenu" style="<?= in_array($currentPage, ['leave_management.php']) ? 'display: block;' : 'display: none;' ?> margin-left: 4px;">
        <li><a href="leave_management.php" class="<?= $currentPage === 'leave_management.php' ? 'active' : '' ?>"><i class='bx bx-calendar'></i><span>All Leaves</span></a></li>
      </ul>
    </li>

    <li><a href="resignation_management.php" class="<?= $currentPage === 'resignation_management.php' ? 'active' : '' ?>"><i class='bx bx-exit'></i><span>Resignation</span></a></li>
    <li><a href="annual_report.php" class="<?= $currentPage === 'annual_report.php' ? 'active' : '' ?>"><i class='bx bx-printer'></i><span>Annual Report</span></a></li>
    <li><a href="manage_users.php" class="<?= $currentPage === 'manage_users.php' ? 'active' : '' ?>"><i class='bx bx-user-pin'></i><span>Manage Users</span></a></li>
  </ul>

  <!-- Logout Button -->
  <div class="logout-container" style="margin-top: auto; padding: 10px;">
    <a href="logout.php" class="logout-btn" style="display: flex; align-items: center; gap: 8px;">
      <i class='bx bx-log-out'></i><span>Log Out</span>
    </a>
  </div>
</aside>

<!-- Dropdown Toggle Script -->
<script>
  document.querySelectorAll('.submenu-toggle').forEach(toggle => {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      const submenu = this.nextElementSibling;
      submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
    });
  });
</script>
