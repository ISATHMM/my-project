<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-fuel-pump"></i> Record Fuel Consumption</h2>
        <a href="index.php?controller=fuel&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-plus-circle"></i> New Fuel Record</h4>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=fuel&action=store">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bus <span class="text-danger">*</span></label>
                        <select name="bus_id" class="form-select" required>
                            <option value="">-- Select Bus --</option>
                            <?php foreach($buses as $bus): ?>
                                <option value="<?= $bus['bus_id'] ?>"><?= $bus['registration_number'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fuel Date <span class="text-danger">*</span></label>
                        <input type="date" name="fuel_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Fuel Liters <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="fuel_liters" class="form-control" placeholder="e.g., 50.00" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Fuel Cost (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="fuel_cost" class="form-control" placeholder="e.g., 15000.00" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Odometer Reading (km)</label>
                        <input type="number" step="0.01" name="odometer_reading" class="form-control" placeholder="Current mileage">
                        <small class="text-muted">Optional but recommended for efficiency calculation</small>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Fuel Record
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