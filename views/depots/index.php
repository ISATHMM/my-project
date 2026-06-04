<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-building"></i> Depot Management</h2>
        <a href="index.php?controller=depot&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Add New Depot
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row">
                <input type="hidden" name="controller" value="depot">
                <input type="hidden" name="action" value="index">
                <div class="col-md-3">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" <?= ($statusFilter == 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($statusFilter == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, location, manager..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="index.php?controller=depot&action=index" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- Depots Grid -->
    <div class="row">
        <?php foreach($depots as $depot): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header <?= $depot['status'] == 'active' ? 'bg-success' : 'bg-secondary' ?> text-white">
                    <i class="bi bi-building"></i> <?= htmlspecialchars($depot['depot_name']) ?>
                    <span class="badge bg-light text-dark float-end">ID: <?= $depot['depot_id'] ?></span>
                </div>
                <div class="card-body">
                    <p><i class="bi bi-geo-alt"></i> <strong>Location:</strong> <?= htmlspecialchars($depot['location']) ?></p>
                    <p><i class="bi bi-telephone"></i> <strong>Contact:</strong> <?= htmlspecialchars($depot['contact_number']) ?></p>
                    <p><i class="bi bi-person"></i> <strong>Manager:</strong> <?= htmlspecialchars($depot['manager_name']) ?></p>
                    <p><i class="bi bi-car-front"></i> <strong>Parking Capacity:</strong> <?= number_format($depot['parking_capacity']) ?></p>
                    <p><i class="bi bi-clock"></i> <strong>Operating Hours:</strong> 
                        <?= substr($depot['operating_hours_start'] ?? '00:00', 0, 5) ?> - 
                        <?= substr($depot['operating_hours_end'] ?? '00:00', 0, 5) ?>
                    </p>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?= $depot['status'] == 'active' ? 'success' : 'danger' ?>">
                            <?= ucfirst($depot['status']) ?>
                        </span>
                    </p>
                </div>
                <div class="card-footer bg-white">
                    <a href="index.php?controller=depot&action=view&id=<?= $depot['depot_id'] ?>" class="btn btn-sm btn-info">View</a>
                    <a href="index.php?controller=depot&action=edit&id=<?= $depot['depot_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <?php if($depot['status'] == 'active'): ?>
                        <a href="index.php?controller=depot&action=toggleStatus&id=<?= $depot['depot_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this depot?')">Deactivate</a>
                    <?php else: ?>
                        <a href="index.php?controller=depot&action=toggleStatus&id=<?= $depot['depot_id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Activate this depot?')">Activate</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($depots)): ?>
            <div class="col-12">
                <div class="alert alert-info">No depots found.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>