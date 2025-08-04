<div class="modal fade" id="editLeaveTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title">Edit Leave Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php
                $leave_type = $edit_data['leave_type'];
                $description = $edit_data['description'];
                include 'leave_type_form_fields.php';
                ?>
            </div>
            <div class="modal-footer">
                <button type="submit" name="update_leave_type" class="btn btn-success">Update</button>
            </div>
        </form>
    </div>
</div>
