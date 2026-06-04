<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit Maintenance Record</h2>
        <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h4 class="mb-0"><i class="bi bi-pencil"></i> Edit Maintenance Record #<?= $maintenance['maintenance_id'] ?></h4>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="alert alert-info">
                <strong>Record ID:</strong> <?= $maintenance['maintenance_id'] ?><br>
                <strong>Bus:</strong> <?= $maintenance['registration_number'] ?>
            </div>
            
            <form method="POST" action="index.php?controller=maintenance&action=update">
                <input type="hidden" name="maintenance_id" value="<?= $maintenance['maintenance_id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bus <span class="text-danger">*</span></label>
                        <select name="bus_id" class="form-select" required>
                            <?php foreach($buses as $bus): ?>
                                <option value="<?= $bus['bus_id'] ?>" <?= $bus['bus_id'] == $maintenance['bus_id'] ? 'selected' : '' ?>>
                                    <?= $bus['registration_number'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Maintenance Date <span class="text-danger">*</span></label>
                        <input type="date" name="maintenance_date" class="form-control" value="<?= $maintenance['maintenance_date'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Maintenance Type <span class="text-danger">*</span></label>
                        <select name="maintenance_type_id" class="form-select" required>
                            <?php foreach($maintenanceTypes as $type): ?>
                                <option value="<?= $type['maintenance_type_id'] ?>" <?= $type['maintenance_type_id'] == $maintenance['maintenance_type_id'] ? 'selected' : '' ?>>
                                    <?= ucfirst(str_replace('_', ' ', $type['type_name'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Cost (Rs) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="cost" class="form-control" value="<?= $maintenance['cost'] ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Next Maintenance Due</label>
                        <input type="date" name="next_maintenance_due" class="form-control" value="<?= $maintenance['next_maintenance_due'] ?>">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($maintenance['description'] ?? '') ?></textarea>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Record
                    </button>
                    <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>