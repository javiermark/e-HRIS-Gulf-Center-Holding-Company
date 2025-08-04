<div class="col-md-6">
  <label>Firstname</label>
  <input type="text" name="first_name" class="form-control" required value="<?= $editEmployee['first_name'] ?? '' ?>">
</div>

<div class="col-md-6">
  <label>Lastname</label>
  <input type="text" name="last_name" class="form-control" required value="<?= $editEmployee['last_name'] ?? '' ?>">
</div>

<div class="col-md-12">
  <label>Address</label>
  <textarea name="address" class="form-control" required><?= $editEmployee['address'] ?? '' ?></textarea>
</div>

<div class="col-md-4">
  <label>Birthdate</label>
  <input type="date" name="birthdate" class="form-control" required value="<?= $editEmployee['birthdate'] ?? '' ?>">
</div>

<div class="col-md-4">
  <label>Contact Info</label>
  <input type="text" name="contact_info" class="form-control" required value="<?= $editEmployee['contact_info'] ?? '' ?>">
</div>

<div class="col-md-4">
  <label>Gender</label>
  <select name="gender" class="form-select" required>
    <option value="">-- Select --</option>
    <option <?= (isset($editEmployee) && $editEmployee['gender'] == 'Male') ? 'selected' : '' ?>>Male</option>
    <option <?= (isset($editEmployee) && $editEmployee['gender'] == 'Female') ? 'selected' : '' ?>>Female</option>
  </select>
</div>

<div class="col-md-4">
  <label>Designation</label>
  <select name="designation" class="form-control" required>
  <option value="">Select Designation</option>
  <?php foreach ($designations as $d): ?>
   <option value="<?= $d['id'] ?>" <?= ($editEmployee['designation_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
    <?= htmlspecialchars($d['designation_name']) ?>
</option>

  <?php endforeach; ?>
</select>

</div>

<div class="col-md-4">
  <label>Email</label>
  <input type="email" name="email" class="form-control" required value="<?= $editEmployee['email'] ?? '' ?>">
</div>

<?php if (!isset($editEmployee)): ?>
<div class="col-md-4">
  <label>Password</label>
  <input type="password" name="password" class="form-control" required>
</div>
<?php endif; ?>

<div class="col-md-6">
  <label>Date Hired</label>
  <input type="date" name="date_hired" class="form-control" required value="<?= $editEmployee['date_hired'] ?? '' ?>">
</div>



<div class="col-md-6">
  <label for="leave_balance" class="form-label">Leave Balance</label>
  <input type="number" name="leave_balance" class="form-control" value="<?= isset($editEmployee) ? $editEmployee['leave_balance'] : 0 ?>" required>
</div>
