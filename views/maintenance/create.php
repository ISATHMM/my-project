<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-tools"></i> Log Maintenance Activity</h2>
        <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-plus-circle"></i> New Maintenance Record</h4>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=maintenance&action=store">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bus <span class="text-danger">*</span></label>
                        <select name="bus_id" id="bus_id" class="form-select" required>
                            <option value="">-- Select Bus --</option>
                            <?php foreach($buses as $bus): ?>
                                <option value="<?= $bus['bus_id'] ?>"><?= $bus['registration_number'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Maintenance Date <span class="text-danger">*</span></label>
                        <input type="date" name="maintenance_date" id="maintenance_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Maintenance Type <span class="text-danger">*</span></label>
                        <select name="maintenance_type_id" id="maintenance_type_id" class="form-select" required>
                            <option value="">-- Select Type --</option>
                            <?php foreach($maintenanceTypes as $type): ?>
                                <option value="<?= $type['maintenance_type_id'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $type['type_name'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Cost (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="cost" id="cost" class="form-control" placeholder="0.00" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Next Maintenance Due</label>
                        <input type="date" name="next_maintenance_due" id="next_maintenance_due" class="form-control">
                        <small class="text-muted">Auto-calculated based on type, or manually set</small>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Describe the maintenance work performed..."></textarea>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Record
                    </button>
                    <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Auto-calculate next maintenance due date based on type
document.getElementById('maintenance_type_id').addEventListener('change', function() {
    var typeId = this.value;
    var maintenanceDate = document.getElementById('maintenance_date').value;
    var cost = document.getElementById('cost').value;
    
    if (typeId && maintenanceDate) {
        fetch('index.php?controller=maintenance&action=apiCalculateNextDue&maintenance_date=' + maintenanceDate + '&type_id=' + typeId + '&cost=' + cost)
            .then(response => response.json())
            .then(data => {
                if (data.next_due_date) {
                    document.getElementById('next_maintenance_due').value = data.next_due_date;
                }
            });
    }
});

document.getElementById('maintenance_date').addEventListener('change', function() {
    var typeId = document.getElementById('maintenance_type_id').value;
    var maintenanceDate = this.value;
    var cost = document.getElementById('cost').value;
    
    if (typeId && maintenanceDate) {
        fetch('index.php?controller=maintenance&action=apiCalculateNextDue&maintenance_date=' + maintenanceDate + '&type_id=' + typeId + '&cost=' + cost)
            .then(response => response.json())
            .then(data => {
                if (data.next_due_date) {
                    document.getElementById('next_maintenance_due').value = data.next_due_date;
                }
            });
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>