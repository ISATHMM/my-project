<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-eye"></i> View Assignment Details</h2>
        <div>
            <a href="index.php?controller=depotAssignment&action=edit&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
               class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="index.php?controller=depotAssignment&action=index" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
    
    <div class="row">
        <!-- User Information Card -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person"></i> User Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr><th style="width:40%">User ID</th><td><?= $assignment['user_id'] ?> </span></tr>
                        <tr><th>Full Name</th><td><?= htmlspecialchars($assignment['full_name']) ?> </span></tr>
                        <tr><th>Username</th><td><?= htmlspecialchars($assignment['username']) ?> </span></tr>
                        <tr><th>Email</th><td><?= htmlspecialchars($assignment['email']) ?> </span></tr>
                        <tr><th>Status</th><td>
                            <span class="badge bg-<?= ($assignment['is_active'] ?? 1) ? 'success' : 'danger' ?>">
                                <?= ($assignment['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                            </span>
                         </span></tr>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Depot Information Card -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-building"></i> Depot Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr><th style="width:40%">Depot ID</th><td><?= $assignment['depot_id'] ?> </span></tr>
                        <tr><th>Depot Name</th><td><?= htmlspecialchars($assignment['depot_name']) ?> </span></tr>
                        <tr><th>Location</th><td><?= htmlspecialchars($assignment['location'] ?? 'N/A') ?> </span></tr>
                        <tr><th>Status</th><td>
                            <span class="badge bg-success">Active</span>
                         </span></tr>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Assignment Details Card -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-link"></i> Assignment Details</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr><th style="width:40%">Assignment ID</th><td><?= $assignment['user_id'] ?>-<?= $assignment['depot_id'] ?> </span></tr>
                        <tr><th>Assigned At</th><td><?= date('F d, Y h:i:s A', strtotime($assignment['assigned_at'])) ?> </span></tr>
                        <tr><th>Assigned By</th><td>
                            <strong><?= htmlspecialchars($assignment['assigned_by_full_name']) ?></strong><br>
                            <small class="text-muted">(<?= htmlspecialchars($assignment['assigned_by_name']) ?>)</small>
                         </span></tr>
                    </span>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Assignment Summary:</strong><br>
                        User <strong><?= htmlspecialchars($assignment['full_name']) ?></strong> 
                        is assigned to depot <strong><?= htmlspecialchars($assignment['depot_name']) ?></strong><br>
                        This assignment was created on <strong><?= date('F d, Y', strtotime($assignment['assigned_at'])) ?></strong>
                        by <strong><?= htmlspecialchars($assignment['assigned_by_full_name']) ?></strong>.
                    </div>
                </div>
            </div>
            
            <hr>
            
            <div class="alert alert-secondary">
                <i class="bi bi-clock-history"></i>
                <strong>Audit Information:</strong><br>
                This assignment can be modified or deleted. All changes are logged in the system audit trail.
            </div>
            
            <div class="d-flex gap-2 mt-3">
                <a href="index.php?controller=depotAssignment&action=edit&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                   class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit Assignment
                </a>
                <a href="index.php?controller=depotAssignment&action=delete&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                   class="btn btn-danger" 
                   onclick="return confirm('Are you sure you want to permanently delete this assignment?');">
                    <i class="bi bi-trash"></i> Delete Assignment
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>