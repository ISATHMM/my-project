<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-fuel-pump"></i> Fuel History</h2>
        <a href="index.php?controller=fuel&action=create" class="btn btn-primary">+ Record Fuel</a>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5>Filter Fuel History</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="fuel">
                <input type="hidden" name="action" value="history">
                <div class="col-md-3">
                    <label>Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? date('Y-m-01') ?>">
                </div>
                <div class="col-md-3">
                    <label>Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? date('Y-m-t') ?>">
                </div>
                <?php if($_SESSION['role'] == 'admin'): ?>
                <div class="col-md-3">
                    <label>Depot</label>
                    <select name="depot" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $dep): ?>
                            <option value="<?= $dep['depot_id'] ?>" <?= ($_GET['depot'] ?? '') == $dep['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dep['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <label>Bus</label>
                    <select name="bus" class="form-select">
                        <option value="">All Buses</option>
                        <?php foreach($buses as $b): ?>
                            <option value="<?= $b['bus_id'] ?>" <?= ($_GET['bus'] ?? '') == $b['bus_id'] ? 'selected' : '' ?>>
                                <?= $b['registration_number'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php?controller=fuel&action=history" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Records Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5>Fuel Records</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Depot</th>
                            <th>Bus</th>
                            <th class="text-end">Liters</th>
                            <th class="text-end">Cost (Rs)</th>
                            <th class="text-end">Odometer</th>
                            <th>Actions</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php foreach($records as $row): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($row['fuel_date'])) ?> </span>
                            <td><?= htmlspecialchars($row['depot_name'] ?? 'N/A') ?> </span>
                            <td><?= $row['registration_number'] ?> </span>
                            <td class="text-end"><?= number_format($row['fuel_liters'], 2) ?> </span>
                            <td class="text-end"><?= number_format($row['fuel_cost'], 2) ?> </span>
                            <td class="text-end"><?= number_format($row['odometer_reading']) ?> </span>
                            <td>
                                <a href="index.php?controller=fuel&action=view&id=<?= $row['fuel_log_id'] ?>" class="btn btn-sm btn-info">View</a>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>