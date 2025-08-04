<div class="mb-3">
  <label for="leave_type_id" class="form-label">Leave Type</label>
  <select name="leave_type_id" id="leave_type_id" class="form-control" required>
    <option value="" disabled selected>Select Leave Type</option>
    <?php
    $leaveTypes = $conn->query("SELECT * FROM leave_type");
    while ($type = $leaveTypes->fetch_assoc()):
    ?>
      <option value="<?= $type['id'] ?>"><?= htmlspecialchars($type['name']) ?></option>
    <?php endwhile; ?>
  </select>
</div>

<div class="mb-3">
  <label for="reason" class="form-label">Reason</label>
  <textarea name="reason" id="reason" class="form-control" rows="3" required></textarea>
</div>

<div class="row">
  <div class="col-md-4 mb-3">
    <label for="from_date" class="form-label">From Date</label>
    <input type="date" name="from_date" class="form-control" required>
  </div>
  <div class="col-md-4 mb-3">
    <label for="to_date" class="form-label">To Date</label>
    <input type="date" name="to_date" class="form-control" required>
  </div>
  <div class="col-md-4 mb-3">
    <label for="return_date" class="form-label">Return to Work Date</label>
    <input type="date" name="return_date" class="form-control" required>
  </div>
</div>
