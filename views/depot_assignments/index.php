<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-building"></i> User Depot Assignment Management</h2>
        <a href="index.php?controller=depotAssignment&action=create" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add New Assignment
        </a>
    </div>
    
    <!-- Success Message -->
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Error Message -->
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Search and Filter Section -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <input type="hidden" name="controller" value="depotAssignment">
                <input type="hidden" name="action" value="index">
                <div class="col-md-5">
                    <input type="text" class="form-control" name="search" placeholder="Search by User or Depot Name..." 
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <select class="form-select" name="depot_filter">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $depot): ?>
                            <option value="<?= $depot['depot_id'] ?>" 
                                    <?= ($_GET['depot_filter'] ?? '') == $depot['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($depot['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-secondary w-100">
                        <i class="bi bi-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Assignments Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Assignments List</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>User Name</th>
                            <th>Depot Name</th>
                            <th>Assigned At</th>
                            <th>Assigned By</th>
                            <th>Actions</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(count($assignments) > 0): ?>
                            <?php foreach($assignments as $assignment): ?>
                                <tr>
                                    <td><?= $assignment['user_id'] ?>-<?= $assignment['depot_id'] ?> </span>
                                    <td>
                                        <strong><?= htmlspecialchars($assignment['full_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($assignment['username']) ?></small>
                                     </span>
                                    <td>
                                        <strong><?= htmlspecialchars($assignment['depot_name']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($assignment['location'] ?? '') ?></small>
                                     </span>
                                    <td><?= date('M d, Y H:i', strtotime($assignment['assigned_at'])) ?> </span>
                                    <td><?= htmlspecialchars($assignment['assigned_by_name']) ?> </span>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="index.php?controller=depotAssignment&action=view&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                                               class="btn btn-sm btn-info" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="index.php?controller=depotAssignment&action=edit&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                                               class="btn btn-sm btn-warning" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="index.php?controller=depotAssignment&action=delete&user_id=<?= $assignment['user_id'] ?>&depot_id=<?= $assignment['depot_id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this assignment?');" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                     </span>
                                 </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox" style="font-size: 2rem;"></i><br>
                                    No assignments found.
                                 </span>
                             </span>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>