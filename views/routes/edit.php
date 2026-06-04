<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit Route</h2>
        <a href="index.php?controller=route&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=route&action=update">
                <input type="hidden" name="route_id" value="<?= $route['route_id'] ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Route Name *</label>
                        <input type="text" name="route_name" class="form-control" value="<?= htmlspecialchars($route['route_name']) ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Service Type *</label>
                        <select name="service_type_id" class="form-select" required>
                            <?php foreach ($serviceTypes as $st): ?>
                                <option value="<?= $st['service_type_id'] ?>" <?= $st['service_type_id'] == $route['service_type_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($st['service_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Start Point *</label>
                        <input type="text" name="start_point" class="form-control" value="<?= htmlspecialchars($route['start_point']) ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">End Point *</label>
                        <input type="text" name="end_point" class="form-control" value="<?= htmlspecialchars($route['end_point']) ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Total Distance (km) *</label>
                        <input type="number" name="total_distance" class="form-control" step="0.01" value="<?= $route['total_distance'] ?>" required min="0">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Estimated Duration (hours) *</label>
                        <input type="number" name="estimated_duration" class="form-control" step="0.5" value="<?= $route['estimated_duration'] ?? 0 ?>" required min="0">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Depot *</label>
                        <select name="depot_id" class="form-select" required>
                            <?php foreach ($depots as $d): ?>
                                <option value="<?= $d['depot_id'] ?>" <?= $d['depot_id'] == $route['depot_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['depot_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select name="is_active" class="form-select" required>
                            <option value="1" <?= $route['is_active'] ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= !$route['is_active'] ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            <option value="Low" <?= ($route['priority'] ?? 'Medium') == 'Low' ? 'selected' : '' ?>>Low</option>
                            <option value="Medium" <?= ($route['priority'] ?? 'Medium') == 'Medium' ? 'selected' : '' ?>>Medium</option>
                            <option value="High" <?= ($route['priority'] ?? 'Medium') == 'High' ? 'selected' : '' ?>>High</option>
                        </select>
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Intermediate Stops</label>
                        <input type="text" name="intermediate_stops" class="form-control" value="<?= htmlspecialchars($route['intermediate_stops'] ?? '') ?>" placeholder="e.g., Stop1, Stop2, Stop3">
                    </div>
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Update Route</button>
                    <a href="index.php?controller=route&action=index" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
