<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-map"></i> Route Management</h2>
        <a href="index.php?controller=route&action=create" class="btn btn-primary">
            <i class="bi bi-plus"></i> Create New Route
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row">
                <input type="hidden" name="controller" value="route">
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
                    <label>Service Type</label>
                    <select name="service" class="form-select">
                        <option value="">All Services</option>
                        <?php foreach($serviceTypes as $st): ?>
                            <option value="<?= $st['service_type_id'] ?>" <?= ($serviceFilter == $st['service_type_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st['service_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Filter</button>
                    <a href="index.php?controller=route&action=index" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if($success): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- Routes Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Route Name</th>
                    <th>Start Point</th>
                    <th>End Point</th>
                    <th>Distance</th>
                    <th>Service Type</th>
                    <th>Depot</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($routes)): ?>
                    <?php foreach ($routes as $route): ?>
                        <tr>
                            <td><?= htmlspecialchars($route['route_name']) ?></td>
                            <td><?= htmlspecialchars($route['start_point']) ?></td>
                            <td><?= htmlspecialchars($route['end_point']) ?></td>
                            <td><?= $route['total_distance'] ?> km</td>
                            <td><?= htmlspecialchars($route['service_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($route['depot_name'] ?? 'N/A') ?></td>
                            <td><span class="badge bg-<?= $route['is_active'] ? 'success' : 'danger' ?>"><?= $route['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <a href="index.php?controller=route&action=view&id=<?= $route['route_id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i> View</a>
                                <a href="index.php?controller=route&action=map&id=<?= $route['route_id'] ?>" class="btn btn-sm btn-success"><i class="bi bi-map"></i> Map</a>
                                <a href="index.php?controller=route&action=edit&id=<?= $route['route_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
                                <a href="index.php?controller=route&action=delete&id=<?= $route['route_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this route?')"><i class="bi bi-trash"></i> Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-inbox"></i> No routes found
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
