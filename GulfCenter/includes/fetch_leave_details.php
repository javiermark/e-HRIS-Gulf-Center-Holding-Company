<?php
require_once 'auth.php';
require_once 'db_connect.php';

if (isset($_POST['leave_id'])) {
    $id = intval($_POST['leave_id']);

    $stmt = $conn->prepare("
        SELECT lr.*, e.first_name, e.last_name, e.email, e.gender, e.contact_info, e.created_at, lt.leave_type 
        FROM leave_requests lr
        LEFT JOIN employees e ON lr.employee_id = e.id
        LEFT JOIN leave_type lt ON lr.leave_type_id = lt.id
        WHERE lr.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $leave = $result->fetch_assoc();

    if ($leave):
?>
    <div class="modal-header">
        <h5 class="modal-title">Leave Request Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body">
        <table class="table table-bordered">
    <tr><td><strong>Employee Name</strong></td><td><?= $leave['first_name'] . ' ' . $leave['last_name'] ?></td></tr>
    <tr><td><strong>Email</strong></td><td><?= $leave['email'] ?></td></tr>
    <tr><td><strong>Contact No.</strong></td><td><?= $leave['contact_info'] ?></td></tr>
    <tr><td><strong>Gender</strong></td><td><?= $leave['gender'] ?></td></tr>
    <tr><td><strong>Leave Type</strong></td><td><?= $leave['leave_type'] ?></td></tr>
    <tr><td><strong>Leave Date</strong></td><td><?= $leave['start_date'] ?> to <?= $leave['end_date'] ?></td></tr>
    <tr><td><strong>Posting Date</strong></td><td><?= $leave['created_at'] ?></td></tr>
    <tr><td><strong>Reason</strong></td><td><?= $leave['reason'] ?></td></tr>
   <tr>
  <td><strong>HR Status</strong></td>
  <td>
    <?= ucfirst(htmlspecialchars($leave['status'])) ?>
  </td>
</tr>


    <tr><td><strong>HR Remark</strong></td><td><?= $leave['hr_remark'] ?: '—' ?></td></tr>
    <tr><td><strong>HR Action Date</strong></td><td><?= $leave['hr_action_date'] ?: '—' ?></td></tr>
</table>


        <?php if (strtolower($leave['status']) === 'pending'): ?>
    <form method="POST" action="includes/action_leave_request.php">
  <input type="hidden" name="leave_id" value="<?= $leave['id'] ?>">
  
 <select name="approval_status" class="form-select" required>
  <option value="approved">Approved</option>
  <option value="rejected">Rejected</option>
</select>


  <textarea name="hr_remark" class="form-control" required></textarea>

  <button type="submit" class="btn btn-primary">Submit</button>
</form>

<?php else: ?>
    <div class="alert alert-info text-center mt-3">
        Action already taken: <strong><?= ucfirst($leave['status']) ?></strong>
    </div>
<?php endif; ?>

<?php
    else:
        echo "<div class='alert alert-danger'>Leave request not found.</div>";
    endif;
}
?>