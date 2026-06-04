<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-plus-circle"></i> Add New User Depot Assignment</h2>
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
        <strong>Note:</strong> Assigning a user to a depot gives them access to that depot's resources. 
        Users can be assigned to multiple depots.
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-building-add"></i> Assignment Details</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="index.php?controller=depotAssignment&action=store">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="user_id" class="form-label"><strong>User <span class="text-danger">*</span></strong></label>
                        <select class="form-select" id="user_id" name="user_id" required>
                            <option value="">-- Select a User --</option>
                            <?php foreach($users as $user): ?>
                                <option value="<?= $user['user_id'] ?>">
                                    <?= htmlspecialchars($user['full_name'] . ' (' . $user['username'] . ') - ' . ucfirst($user['role_name'] ?? 'Unknown')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select the user to assign to a depot</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="depot_id" class="form-label"><strong>Depot <span class="text-danger">*</span></strong></label>
                        <select class="form-select" id="depot_id" name="depot_id" required>
                            <option value="">-- Select a Depot --</option>
                            <?php foreach($depots as $depot): ?>
                                <option value="<?= $depot['depot_id'] ?>">
                                    <?= htmlspecialchars($depot['depot_name']) ?> - <?= htmlspecialchars($depot['location']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Select the depot to assign the user to</small>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="assigned_by" class="form-label"><strong>Assigned By</strong></label>
                        <input type="text" class="form-control bg-light" id="assigned_by" 
                               value="<?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin') ?>" disabled>
                        <small class="form-text text-muted">Auto-filled with current user</small>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Create Assignment
                    </button>
                    <a href="index.php?controller=depotAssignment&action=index" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Current Assignments Preview (Optional) -->
    <div class="card mt-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Recent Assignments</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">Recent assignments will appear here after creation.</p>
        </div>
    </div>
</div>

<script>
document.getElementById('user_id').addEventListener('change', function() {
    var userId = this.value;
    if (userId) {
        // Optional: AJAX call to check existing assignments for this user
        console.log('User selected: ' + userId);
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>