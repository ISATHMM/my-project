<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <!-- Page Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-fuel-pump"></i> Fuel Consumption Records</h2>
        <a href="index.php?controller=fuel&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Record Fuel
        </a>
    </div>
    
    <!-- Search and Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-search"></i> Search & Filter</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="fuel">
                <input type="hidden" name="action" value="index">
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Depot</label>
                    <select name="depot" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $dep): ?>
                            <option value="<?= $dep['depot_id'] ?>" <?= ($_GET['depot'] ?? '') == $dep['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dep['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bus</label>
                    <select name="bus" class="form-select">
                        <option value="">All Buses</option>
                        <?php foreach($buses as $b): ?>
                            <option value="<?= $b['bus_id'] ?>" <?= ($_GET['bus'] ?? '') == $b['bus_id'] ? 'selected' : '' ?>>
                                <?= $b['registration_number'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Route</label>
                    <select name="route" class="form-select">
                        <option value="">All Routes</option>
                        <?php foreach($routes as $r): ?>
                            <option value="<?= $r['route_id'] ?>" <?= ($_GET['route'] ?? '') == $r['route_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['route_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Driver</label>
                    <select name="driver" class="form-select">
                        <option value="">All Drivers</option>
                        <?php foreach($drivers as $d): ?>
                            <option value="<?= $d['driver_id'] ?>" <?= ($_GET['driver'] ?? '') == $d['driver_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['driver_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-search"></i> Search
                    </button>
                    <a href="index.php?controller=fuel&action=index" class="btn btn-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Fuel Records Table -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Fuel Records</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Depot</th>
                            <th>Bus</th>
                            <th class="text-end">Liters</th>
                            <th class="text-end">Cost (Rs)</th>
                            <th class="text-end">Odometer (km)</th>
                            <th>Recorded By</th>
                            <th class="text-center">Actions</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($fuelLogs)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">No fuel records found</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($fuelLogs as $row): ?>
                            <tr>
                                <td><?= $row['fuel_log_id'] ?> </span>
                                <td><?= date('d/m/Y', strtotime($row['fuel_date'])) ?> </span>
                                <td><?= htmlspecialchars($row['depot_name'] ?? 'N/A') ?> </span>
                                <td><?= $row['registration_number'] ?> </span>
                                <td class="text-end"><?= number_format($row['fuel_liters'], 2) ?> </span>
                                <td class="text-end"><?= number_format($row['fuel_cost'], 2) ?> </span>
                                <td class="text-end"><?= number_format($row['odometer_reading']) ?> </span>
                                <td><?= htmlspecialchars($row['recorded_by_name'] ?? 'N/A') ?> </span>
                                <td class="text-center">
                                    <a href="index.php?controller=fuel&action=view&id=<?= $row['fuel_log_id'] ?>" class="btn btn-sm btn-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="index.php?controller=fuel&action=edit&id=<?= $row['fuel_log_id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="index.php?controller=fuel&action=delete&id=<?= $row['fuel_log_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                             </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Fuel Efficiency Trends Card (Admin Only) -->
    <?php if($_SESSION['role'] == 'admin' && !empty($monthlyTrends)): ?>
    <div class="card">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-graph-up"></i> Fuel Efficiency Trends (Monthly)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Month</th>
                            <th class="text-end">Total Liters</th>
                            <th class="text-end">Total Cost (Rs)</th>
                            <th class="text-end">Refuel Count</th>
                            <th class="text-end">Avg Cost/Liter (Rs)</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php foreach($monthlyTrends as $trend): ?>
                        <tr>
                            <td><?= $trend['month_name'] ?? $trend['month'] ?> </span>
                            <td class="text-end"><?= number_format($trend['total_liters'], 2) ?> </span>
                            <td class="text-end"><?= number_format($trend['total_cost'], 2) ?> </span>
                            <td class="text-end"><?= $trend['refuel_count'] ?> </span>
                            <td class="text-end"><?= number_format($trend['avg_cost_per_liter'], 2) ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>