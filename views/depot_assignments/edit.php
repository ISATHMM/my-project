<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit User Depot Assignment</h2>
        <a href="index.php?controller=depotAssignment&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
    </div>
    
    <!-- Error Message -->
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Note:</strong> Editing an assignment will replace the current assignment with the new selection.
        The original assignment will be removed and a new one will be created.
    </div>
    
    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Assignment</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?controller=depotAssignment&action=update">
                <input type="hidden" name="old_user_id" value="<?= $assignment['user_id'] ?>">
                <input type="hidden" name="old_depot_id" value="<?= $assignment['depot_id'] ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="user_id" class="form-label"><strong>User <span class="text-danger">*</span></strong></label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <?php foreach($allUsers as $u): ?>
                                <option value="<?= $u['user_id'] ?>" <?= $u['user_id'] == $assignment['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u['full_name'] . ' (' . $u['username'] . ') - ' . ucfirst($u['role_name'] ?? 'Unknown')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Current: <strong><?= htmlspecialchars($user['full_name'] ?? '') ?></strong></small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="depot_id" class="form-label"><strong>Depot <span class="text-danger">*</span></strong></label>
                        <select class="form-select" id="depot_id" name="depot_id" required>
                            <?php foreach($allDepots as $d): ?>
                                <option value="<?= $d['depot_id'] ?>" <?= $d['depot_id'] == $assignment['depot_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['depot_name']) ?> - <?= htmlspecialchars($d['location']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Current: <strong><?= htmlspecialchars($depot['depot_name'] ?? '') ?></strong></small>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="assigned_at" class="form-label"><strong>Original Assigned At</strong></label>
                        <input type="text" class="form-control bg-light" id="assigned_at" 
                               value="<?= date('M d, Y H:i:s', strtotime($assignment['assigned_at'])) ?>" disabled>
                        <small class="form-text text-muted">Original assignment time (read-only)</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="assigned_by" class="form-label"><strong>Original Assigned By</strong></label>
                        <input type="text" class="form-control bg-light" id="assigned_by" 
                               value="<?= htmlspecialchars($assignment['assigned_by_name'] ?? '') ?>" disabled>
                        <small class="form-text text-muted">Original assigner (read-only)</small>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Save Changes
                    </button>
                    <a href="index.php?controller=depotAssignment&action=view&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                       class="btn btn-info">
                        <i class="bi bi-eye"></i> View Original
                    </a>
                    <a href="index.php?controller=depotAssignment&action=index" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Warning about reassignment -->
    <div class="alert alert-warning mt-3">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>Warning:</strong> Changing the user or depot will remove the existing assignment and create a new one.
        This action will be logged in the audit trail.
    </div>
</div>

<script>
document.getElementById('user_id').addEventListener('change', function() {
    var userId = this.value;
    var depotId = document.getElementById('depot_id').value;
    if (userId && depotId) {
        // Optional: AJAX call to check if this combination already exists
        console.log('Checking assignment for User: ' + userId + ', Depot: ' + depotId);
    }
});

document.getElementById('depot_id').addEventListener('change', function() {
    var userId = document.getElementById('user_id').value;
    var depotId = this.value;
    if (userId && depotId) {
        console.log('Checking assignment for User: ' + userId + ', Depot: ' + depotId);
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>