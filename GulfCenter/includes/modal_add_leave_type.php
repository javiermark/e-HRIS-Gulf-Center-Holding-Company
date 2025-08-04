<div class="modal fade" id="addLeaveTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Leave Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php $leave_type = ""; $description = ""; include 'leave_type_form_fields.php'; ?>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_leave_type" class="btn btn-primary">Add</button>
            </div>
        </form>
    </div>
</div>
