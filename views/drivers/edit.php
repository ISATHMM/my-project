<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit Driver: <?= htmlspecialchars($driver['driver_name']) ?></h2>
        <a href="index.php?controller=driver&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="driver_id" value="<?= $driver['driver_id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="driver_name" class="form-control" required value="<?= htmlspecialchars($driver['driver_name']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">License Number *</label>
                        <input type="text" name="license_number" class="form-control" required value="<?= htmlspecialchars($driver['license_number']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">License Expiry Date *</label>
                        <input type="date" name="license_expiry_date" class="form-control" required value="<?= $driver['license_expiry_date'] ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number *</label>
                        <input type="tel" name="contact_number" class="form-control" required value="<?= htmlspecialchars($driver['contact_number']) ?>">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($driver['address'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($driver['email'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Working Hours</label>
                        <input type="number" name="working_hours" class="form-control" step="0.5" value="<?= $driver['working_hours'] ?? 0 ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="driver_status_id" class="form-select">
                            <?php foreach($statuses as $status): ?>
                                <option value="<?= $status['driver_status_id'] ?>" <?= ($driver['driver_status_id'] == $status['driver_status_id']) ? 'selected' : '' ?>><?= ucfirst($status['status_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Depot</label>
                        <select name="depot_id" class="form-select">
                            <?php foreach($depots as $depot): ?>
                                <option value="<?= $depot['depot_id'] ?>" <?= ($driver['depot_id'] == $depot['depot_id']) ? 'selected' : '' ?>><?= htmlspecialchars($depot['depot_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Update Driver</button>
                <a href="index.php?controller=driver&action=index" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>