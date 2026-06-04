<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-pencil-square"></i> Edit User</h2>
        <a href="index.php?controller=user&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Note:</strong> Username and Email cannot be changed.
    </div>
    
    <div class="card">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-person-gear"></i> Edit User: <?= htmlspecialchars($user['username']) ?></h5>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=user&action=update">
                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                        <small class="text-muted">Username cannot be changed</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        <small class="text-muted">Email cannot be changed</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="tel" name="contact_number" class="form-control" value="<?= htmlspecialchars($user['contact_number']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role_id" id="role_id" class="form-select" required>
                            <?php foreach($roles as $r): ?>
                                <option value="<?= $r['role_id'] ?>" <?= $r['role_id'] == $user['role_id'] ? 'selected' : '' ?>>
                                    <?= ucfirst($r['role_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3" id="depot_div" style="display: <?= $user['role_name'] == 'supervisor' ? 'block' : 'none' ?>;">
                        <label class="form-label">Assigned Depot</label>
                        <select name="depot_id" class="form-select">
                            <option value="">-- None --</option>
                            <?php foreach($depots as $d): ?>
                                <option value="<?= $d['depot_id'] ?>" <?= ($userDepotId ?? '') == $d['depot_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['depot_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3 form-check">
                        <input type="checkbox" name="is_active" class="form-check-input" id="is_active" <?= $user['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active Account</label>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Update User</button>
                    <a href="index.php?controller=user&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('role_id').addEventListener('change', function() {
    var roleId = this.value;
    var depotDiv = document.getElementById('depot_div');
    // role_id = 2 is supervisor
    if (roleId == 2) {
        depotDiv.style.display = 'block';
    } else {
        depotDiv.style.display = 'none';
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>