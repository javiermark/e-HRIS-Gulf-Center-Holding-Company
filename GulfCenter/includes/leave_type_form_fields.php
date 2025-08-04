<div class="mb-3">
    <label for="leave_type" class="form-label">Leave Type</label>
    <input type="text" class="form-control" name="leave_type" value="<?= $leave_type ?? '' ?>" required>
</div>
<div class="mb-3">
    <label for="description" class="form-label">Description</label>
    <textarea class="form-control" name="description" rows="3" required><?= $description ?? '' ?></textarea>
</div>
