<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-person-plus"></i> Add New User (Staff or Driver)</h2>
        <a href="index.php?controller=user&action=supervisorIndex" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Your Privileges:</strong> You can only create <strong>Staff (Logistics Officer)</strong> or <strong>Driver</strong> accounts for your assigned depot.<br>
        <strong>Assigned Depot ID:</strong> <?= $depotId ?>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-person-badge"></i> User Information</h5>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="index.php?controller=user&action=supervisorStore">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" required>
                        <small class="text-muted">Unique username for login</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required>
                        <small class="text-muted">Minimum 6 characters recommended</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                        <small class="text-muted">Valid email address for communication</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="tel" name="contact_number" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach($allowedRoles as $role): ?>
                                <option value="<?= $role['role_id'] ?>"><?= ucfirst($role['role_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Staff = Logistics Officer, Driver = Bus Driver</small>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-person-plus"></i> Create User
                    </button>
                    <a href="index.php?controller=user&action=supervisorIndex" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>