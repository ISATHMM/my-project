<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-plus-circle"></i> Register New Bus</h2>
        <a href="index.php?controller=bus&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Registration Number *</label>
                        <input type="text" name="registration_number" class="form-control" required placeholder="e.g., NP-1234">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bus Type *</label>
                        <select name="bus_type_id" class="form-select" required>
                            <option value="">Select Type</option>
                            <?php foreach($busTypes as $type): ?>
                                <option value="<?= $type['bus_type_id'] ?>"><?= ucfirst($type['type_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Seating Capacity *</label>
                        <input type="number" name="seating_capacity" class="form-control" required min="1" max="100">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fuel Type *</label>
                        <select name="fuel_type_id" class="form-select" required>
                            <option value="">Select Fuel Type</option>
                            <?php foreach($fuelTypes as $fuel): ?>
                                <option value="<?= $fuel['fuel_type_id'] ?>"><?= ucfirst($fuel['fuel_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Current Mileage (km)</label>
                        <input type="number" name="current_mileage" class="form-control" step="1" value="0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status *</label>
                        <select name="bus_status_id" class="form-select" required>
                            <?php foreach($busStatuses as $status): ?>
                                <option value="<?= $status['bus_status_id'] ?>"><?= ucfirst($status['status_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Depot *</label>
                        <select name="depot_id" class="form-select" required>
                            <option value="">Select Depot</option>
                            <?php foreach($depots as $depot): ?>
                                <option value="<?= $depot['depot_id'] ?>"><?= htmlspecialchars($depot['depot_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Register Bus</button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>