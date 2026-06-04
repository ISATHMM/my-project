<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-tools"></i> Maintenance Management</h2>
        <a href="index.php?controller=maintenance&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Log Maintenance
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Maintenance Records</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="maintenance">
                <input type="hidden" name="action" value="index">
                <div class="col-md-2">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Depot</label>
                    <select name="depot_id" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $depot): ?>
                            <option value="<?= $depot['depot_id'] ?>" <?= ($_GET['depot_id'] ?? '') == $depot['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($depot['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bus</label>
                    <select name="bus_id" class="form-select">
                        <option value="">All Buses</option>
                        <?php foreach($buses as $bus): ?>
                            <option value="<?= $bus['bus_id'] ?>" <?= ($_GET['bus_id'] ?? '') == $bus['bus_id'] ? 'selected' : '' ?>>
                                <?= $bus['registration_number'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Maintenance Type</label>
                    <select name="type_id" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach($maintenanceTypes as $type): ?>
                            <option value="<?= $type['maintenance_type_id'] ?>" <?= ($_GET['type_id'] ?? '') == $type['maintenance_type_id'] ? 'selected' : '' ?>>
                                <?= ucfirst(str_replace('_', ' ', $type['type_name'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Apply Filters</button>
                    <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">Reset</a>
                    <a href="index.php?controller=maintenance&action=export&<?= http_build_query($_GET) ?>" class="btn btn-success float-end">
                        <i class="bi bi-download"></i> Export to CSV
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
    
    <!-- Maintenance Records Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Maintenance Records</h5>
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
                            <th>Type</th>
                            <th>Description</th>
                            <th class="text-end">Cost (Rs)</th>
                            <th>Next Due</th>
                            <th>Actions</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($maintenances)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">No maintenance records found</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($maintenances as $row): ?>
                            <tr>
                                <td><?= $row['maintenance_id'] ?> </span>
                                <td><?= date('d/m/Y', strtotime($row['maintenance_date'])) ?> </span>
                                <td><?= htmlspecialchars($row['depot_name'] ?? 'N/A') ?> </span>
                                <td><?= $row['registration_number'] ?> </span>
                                <td><?= ucfirst(str_replace('_', ' ', $row['maintenance_type'])) ?> </span>
                                <td><?= substr(htmlspecialchars($row['description'] ?? ''), 0, 50) ?>...</span>
                                <td class="text-end"><?= number_format($row['cost'], 2) ?> </span>
                                <td>
                                    <?php if($row['next_maintenance_due']): ?>
                                        <?php
                                        $daysLeft = (strtotime($row['next_maintenance_due']) - time()) / 86400;
                                        $badgeClass = $daysLeft < 0 ? 'danger' : ($daysLeft < 7 ? 'warning' : 'secondary');
                                        ?>
                                        <span class="badge bg-<?= $badgeClass ?>"><?= date('d/m/Y', strtotime($row['next_maintenance_due'])) ?></span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                 </span>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="index.php?controller=maintenance&action=view&id=<?= $row['maintenance_id'] ?>" class="btn btn-sm btn-info" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="index.php?controller=maintenance&action=edit&id=<?= $row['maintenance_id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="index.php?controller=maintenance&action=delete&id=<?= $row['maintenance_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                 </span>
                             </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>