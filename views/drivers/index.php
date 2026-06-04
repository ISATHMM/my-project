<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-people"></i> Driver Management</h2>
        <a href="index.php?controller=driver&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Add New Driver
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row">
                <input type="hidden" name="controller" value="driver">
                <input type="hidden" name="action" value="index">
                <div class="col-md-4">
                    <label>Depot</label>
                    <select name="depot" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $d): ?>
                            <option value="<?= $d['depot_id'] ?>" <?= ($depotFilter == $d['depot_id']) ? 'selected' : '' ?>><?= htmlspecialchars($d['depot_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <?php foreach($statuses as $s): ?>
                            <option value="<?= $s['driver_status_id'] ?>" <?= ($statusFilter == $s['driver_status_id']) ? 'selected' : '' ?>><?= ucfirst($s['status_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="index.php?controller=driver&action=index" class="btn btn-secondary">Reset</a>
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
    
    <!-- Drivers Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th><th>Name</th><th>License No</th><th>License Expiry</th><th>Contact</th><th>Depot</th><th>Status</th><th>Actions</th>
                 </tr>
            </thead>
            <tbody>
                <?php foreach($drivers as $driver): ?>
                <tr>
                    <td><?= $driver['driver_id'] ?> </span>
                    <td><?= htmlspecialchars($driver['driver_name']) ?> </span>
                    <td><?= htmlspecialchars($driver['license_number']) ?> </span>
                    <td><?= date('Y-m-d', strtotime($driver['license_expiry_date'])) ?> </span>
                    <td><?= htmlspecialchars($driver['contact_number']) ?> </span>
                    <td><?= htmlspecialchars($driver['depot_name'] ?? 'N/A') ?> </span>
                    <td>
                        <?php
                        $statusClass = match($driver['status_name']) {
                            'available' => 'success',
                            'on_route' => 'primary',
                            'off_duty' => 'secondary',
                            'on_leave' => 'warning',
                            default => 'dark'
                        };
                        ?>
                        <span class="badge bg-<?= $statusClass ?>"><?= ucfirst($driver['status_name']) ?></span>
                     </span>
                    <td>
                        <a href="index.php?controller=driver&action=view&id=<?= $driver['driver_id'] ?>" class="btn btn-sm btn-info">View</a>
                        <a href="index.php?controller=driver&action=edit&id=<?= $driver['driver_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <?php if($driver['is_active']): ?>
                            <a href="index.php?controller=driver&action=softDelete&id=<?= $driver['driver_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this driver?')">Deactivate</a>
                        <?php else: ?>
                            <a href="index.php?controller=driver&action=reactivate&id=<?= $driver['driver_id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Reactivate this driver?')">Reactivate</a>
                        <?php endif; ?>
                     </span>
                </span>
                <?php endforeach; ?>
                <?php if(empty($drivers)): ?>
                    <tr><td colspan="8" class="text-center">No drivers found</td></tr>
                <?php endif; ?>
            </tbody>
        </span>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>