<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit Depot: <?= htmlspecialchars($depot['depot_name']) ?></h2>
        <a href="index.php?controller=depot&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=depot&action=update">
                <input type="hidden" name="depot_id" value="<?= $depot['depot_id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Depot Name *</label>
                        <input type="text" name="depot_name" class="form-control" required value="<?= htmlspecialchars($depot['depot_name']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Location *</label>
                        <input type="text" name="location" class="form-control" required value="<?= htmlspecialchars($depot['location']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number *</label>
                        <input type="tel" name="contact_number" class="form-control" required value="<?= htmlspecialchars($depot['contact_number']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Manager Name *</label>
                        <input type="text" name="manager_name" class="form-control" required value="<?= htmlspecialchars($depot['manager_name']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Parking Capacity</label>
                        <input type="number" name="parking_capacity" class="form-control" value="<?= $depot['parking_capacity'] ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Operating Hours Start</label>
                        <input type="time" name="operating_hours_start" class="form-control" value="<?= substr($depot['operating_hours_start'] ?? '', 0, 5) ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Operating Hours End</label>
                        <input type="time" name="operating_hours_end" class="form-control" value="<?= substr($depot['operating_hours_end'] ?? '', 0, 5) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Update Depot</button>
                <a href="index.php?controller=depot&action=index" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>