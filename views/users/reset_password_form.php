<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-key"></i> Reset Password</h2>
        <a href="index.php?controller=user&action=index" class="btn btn-secondary">Back to List</a>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4>Reset Password for: <?= htmlspecialchars($user['full_name']) ?></h4>
        </div>
        <div class="card-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="alert alert-info">
                <strong>User Details:</strong><br>
                Username: <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                Role: <strong><?= ucfirst($user['role_name']) ?></strong>
            </div>
            
            <form method="POST" action="index.php?controller=user&action=resetPassword">
                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                <div class="mb-3">
                    <label class="form-label">New Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password')">
                            <i class="bi bi-eye-slash" id="new_password_icon"></i>
                        </button>
                    </div>
                    <small class="text-muted">Minimum 6 characters</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                            <i class="bi bi-eye-slash" id="confirm_password_icon"></i>
                        </button>
                    </div>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-key"></i> Reset Password
                    </button>
                    <a href="index.php?controller=user&action=generateRandomPassword&id=<?= $user['user_id'] ?>" 
                       class="btn btn-warning" 
                       onclick="return confirm('Generate a random password for this user?')">
                        <i class="bi bi-shuffle"></i> Generate Random Password
                    </a>
                    <a href="index.php?controller=user&action=index" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    var passwordField = document.getElementById(fieldId);
    var icon = document.getElementById(fieldId + '_icon');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    } else {
        passwordField.type = 'password';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    }
}
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>