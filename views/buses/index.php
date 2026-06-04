<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-bus-front"></i> Bus Management</h2>
        <a href="index.php?controller=bus&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Register New Bus
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row">
                <input type="hidden" name="controller" value="bus">
                <input type="hidden" name="action" value="index">
                <div class="col-md-4">
                    <label>Depot</label>
                    <select name="depot" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $d): ?>
                            <option value="<?= $d['depot_id'] ?>" <?= ($depotFilter == $d['depot_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <?php foreach($statuses as $s): ?>
                            <option value="<?= $s['bus_status_id'] ?>" <?= ($statusFilter == $s['bus_status_id']) ? 'selected' : '' ?>>
                                <?= ucfirst($s['status_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="index.php?controller=bus&action=index" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- Buses Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th><th>Registration</th><th>Type</th><th>Capacity</th><th>Fuel</th><th>Mileage</th><th>Depot</th><th>Status</th><th>Actions</th>
                 </span>
            </thead>
            <tbody>
                <?php foreach($buses as $bus): ?>
                <tr>
                    <td><?= $bus['bus_id'] ?> </span>
                    <td><?= $bus['registration_number'] ?> </span>
                    <td><?= $bus['type_name'] ?> </span>
                    <td><?= $bus['seating_capacity'] ?> </span>
                    <td><?= $bus['fuel_name'] ?> </span>
                    <td><?= number_format($bus['current_mileage']) ?> km</span> </span>
                    <td><?= htmlspecialchars($bus['depot_name']) ?> </span>
                    <td><span class="badge bg-<?= $bus['status_name'] == 'available' ? 'success' : 'warning' ?>"><?= ucfirst($bus['status_name']) ?></span> </span>
                    <td>
                        <a href="index.php?controller=bus&action=view&id=<?= $bus['bus_id'] ?>" class="btn btn-sm btn-info">View</a>
                        <a href="index.php?controller=bus&action=edit&id=<?= $bus['bus_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <?php if($bus['status_name'] != 'retired'): ?>
                            <a href="index.php?controller=bus&action=softDelete&id=<?= $bus['bus_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this bus?')">Deactivate</a>
                        <?php else: ?>
                            <a href="index.php?controller=bus&action=reactivate&id=<?= $bus['bus_id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Reactivate this bus?')">Reactivate</a>
                        <?php endif; ?>
                        <a href="index.php?controller=bus&action=delete&id=<?= $bus['bus_id'] ?>" class="btn btn-sm btn-dark" onclick="return confirm('Permanently delete this bus?')">Delete</a>
                     </span>
                </span>
                <?php endforeach; ?>
            </tbody>
        </span>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>