<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-people"></i> All User Management</h2>
        <a href="index.php?controller=user&action=create" class="btn btn-primary">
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
    
    <!-- Error Message -->
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Password Reset Success Message -->
    <?php if(isset($resetPassword)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-key-fill"></i> 
            <strong>Password Reset Successful!</strong><br>
            User: <strong><?= htmlspecialchars($resetUser) ?></strong><br>
            New Password: <strong><?= htmlspecialchars($resetPassword) ?></strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <i class="bi bi-info-circle-fill"></i> 
        <strong>Admin Privileges:</strong> You can create <strong>Admin</strong> and <strong>Supervisor</strong> accounts. 
        You can update, deactivate, reactivate, or permanently delete any user account. 
        <span class="text-danger">Note: At least one admin account must remain active.</span>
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
                    <th>Depot</th>
                    <th>Status</th>
                    <th>Actions</th>
                 </span>
            </thead>
            <tbody>
                <?php foreach($users as $row): ?>
                <tr>
                    <td><?= $row['user_id'] ?> </span>
                    <td><?= htmlspecialchars($row['username']) ?> </span>
                    <td><?= htmlspecialchars($row['full_name']) ?> </span>
                    <td><?= htmlspecialchars($row['email']) ?> </span>
                    <td>
                        <?php
                        // Safely get role name with fallback
                        $roleName = $row['role_name'] ?? ($row['role'] ?? 'N/A');
                        $roleClass = match(strtolower($roleName)) {
                            'admin' => 'danger',
                            'supervisor' => 'warning',
                            'staff' => 'primary',
                            'driver' => 'success',
                            default => 'secondary'
                        };
                        ?>
                        <span class="badge bg-<?= $roleClass ?>">
                            <?= ucfirst($roleName) ?>
                        </span>
                    </span>
                    <td><?= htmlspecialchars($row['depot_name'] ?? 'N/A') ?> </span>
                    <td>
                        <?php if($row['is_active'] == 1): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </span>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="index.php?controller=user&action=view&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-info" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="index.php?controller=user&action=edit&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="index.php?controller=user&action=resetPasswordForm&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-secondary" title="Reset Password">
                                <i class="bi bi-key"></i>
                            </a>
                            <?php if($row['is_active'] == 1): ?>
                                <a href="index.php?controller=user&action=softDelete&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this user?')" title="Deactivate">
                                    <i class="bi bi-person-x"></i>
                                </a>
                            <?php else: ?>
                                <a href="index.php?controller=user&action=reactivate&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Reactivate this user?')" title="Reactivate">
                                    <i class="bi bi-person-check"></i>
                                </a>
                            <?php endif; ?>
                            <?php 
                            $roleNameCheck = $row['role_name'] ?? ($row['role'] ?? '');
                            $isLastAdmin = ($roleNameCheck == 'admin' && $adminCount <= 1 && $row['is_active'] == 1);
                            ?>
                            <?php if(!$isLastAdmin): ?>
                                <a href="index.php?controller=user&action=hardDelete&id=<?= $row['user_id'] ?>" class="btn btn-sm btn-dark" onclick="return confirm('PERMANENTLY DELETE this user? This action cannot be undone!')" title="Permanent Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            <?php else: ?>
                                <button class="btn btn-sm btn-dark" disabled title="Cannot delete the last admin account">
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </span>
                 </span>
                <?php endforeach; ?>
            </tbody>
        </span>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>