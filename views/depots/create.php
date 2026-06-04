<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-plus-circle"></i> Add New Depot</h2>
        <a href="index.php?controller=depot&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=depot&action=store">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Depot Name *</label>
                        <input type="text" name="depot_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Location *</label>
                        <input type="text" name="location" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number *</label>
                        <input type="tel" name="contact_number" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Manager Name *</label>
                        <input type="text" name="manager_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Parking Capacity</label>
                        <input type="number" name="parking_capacity" class="form-control" value="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Operating Hours Start</label>
                        <input type="time" name="operating_hours_start" class="form-control">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Operating Hours End</label>
                        <input type="time" name="operating_hours_end" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Create Depot</button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>