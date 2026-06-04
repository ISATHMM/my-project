<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-people"></i> User Management (Staff & Drivers)</h2>
        <a href="index.php?controller=user&action=supervisorCreate" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Add New User
        </a>
    </div>
    
    <!-- Success Message -->
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Depot:</strong> <?= htmlspecialchars($depotName) ?><br>
        <strong>Your Privileges:</strong> You can create, update, and view <strong>Staff (Logistics Officer)</strong> and <strong>Driver</strong> accounts for your assigned depot only. 
        You cannot delete accounts or create Admin/Supervisor accounts.
    </div>
    
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                 </span>
            </thead>
            <tbody>
                <?php if(empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No users found. Click "Add New User" to create Staff or Driver.</span>
                     </span>
                <?php else: ?>
                    <?php foreach($users as $row): ?>
                    <tr>
                        <td><?= $row['user_id'] ?> </span>
                        <td><?= htmlspecialchars($row['username']) ?> </span>
                        <td><?= htmlspecialchars($row['full_name']) ?> </span>
                        <td><?= htmlspecialchars($row['email']) ?> </span>
                        <td>
                            <span class="badge <?= $row['role_name'] == 'staff' ? 'bg-primary' : 'bg-success' ?>">
                                <?= ucfirst($row['role_name']) ?>
                            </span>
                        </span>
                        <td>
                            <?php if($row['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Inactive</span>
                            <?php endif; ?>
                        </span>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="index.php?controller=user&action=supervisorView&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-info" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="index.php?controller=user&action=supervisorEdit&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </span>
                     </span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </span>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>