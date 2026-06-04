<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit Fuel Record</h2>
        <a href="index.php?controller=fuel&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0"><i class="bi bi-pencil"></i> Edit Fuel Record #<?= $fuel['fuel_log_id'] ?></h4>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="alert alert-info">
                <strong>Record ID:</strong> <?= $fuel['fuel_log_id'] ?><br>
                <strong>Originally recorded by:</strong> <?= htmlspecialchars($fuel['recorded_by_name'] ?? 'N/A') ?>
            </div>
            
            <form method="POST" action="index.php?controller=fuel&action=update">
                <input type="hidden" name="fuel_log_id" value="<?= $fuel['fuel_log_id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bus <span class="text-danger">*</span></label>
                        <select name="bus_id" class="form-select" required>
                            <option value="">-- Select Bus --</option>
                            <?php foreach($buses as $bus): ?>
                                <option value="<?= $bus['bus_id'] ?>" <?= $bus['bus_id'] == $fuel['bus_id'] ? 'selected' : '' ?>>
                                    <?= $bus['registration_number'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fuel Date <span class="text-danger">*</span></label>
                        <input type="date" name="fuel_date" class="form-control" value="<?= $fuel['fuel_date'] ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Fuel Liters <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="fuel_liters" class="form-control" value="<?= $fuel['fuel_liters'] ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Fuel Cost (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="fuel_cost" class="form-control" value="<?= $fuel['fuel_cost'] ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Odometer Reading (km)</label>
                        <input type="number" step="0.01" name="odometer_reading" class="form-control" value="<?= $fuel['odometer_reading'] ?>">
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Record
                    </button>
                    <a href="index.php?controller=fuel&action=index" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>