<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-person-plus"></i> Add New User</h2>
        <a href="index.php?controller=user&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Admin Privileges:</strong> You can create <strong>Admin</strong> and <strong>Supervisor</strong> accounts.
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-person-badge"></i> User Information</h5>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=user&action=store">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required>
                        <small class="text-muted">3-20 characters (letters, numbers, underscore)</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="tel" name="contact_number" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role_id" id="role_id" class="form-select" required>
                            <?php foreach($allowedRoles as $role): ?>
                                <option value="<?= $role['role_id'] ?>"><?= ucfirst($role['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3" id="depot_div" style="display:none">
                        <label class="form-label">Assign to Depot (for Supervisor)</label>
                        <select name="depot_id" class="form-select">
                            <option value="">-- Select Depot --</option>
                            <?php foreach($depots as $depot): ?>
                                <option value="<?= $depot['depot_id'] ?>"><?= htmlspecialchars($depot['depot_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <hr>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Create User</button>
                <a href="index.php?controller=user&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Cancel</a>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('role_id').addEventListener('change', function() {
    var roleId = this.value;
    var depotDiv = document.getElementById('depot_div');
    // Get selected option text to check role name
    var selectedOption = this.options[this.selectedIndex];
    var roleName = selectedOption.text.toLowerCase();
    if (roleName == 'supervisor') {
        depotDiv.style.display = 'block';
    } else {
        depotDiv.style.display = 'none';
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>