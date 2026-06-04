<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-trash"></i> Cleanup Old Audit Logs</h2>
        <a href="index.php?controller=audit&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <div class="card">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Warning: This action cannot be undone!</h5>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <strong>Current Audit Log Information:</strong><br>
                Total logs: <strong><?= number_format($logCount) ?></strong><br>
                Oldest log date: <strong><?= $oldestLog ? date('d/m/Y', strtotime($oldestLog)) : 'N/A' ?></strong>
            </div>
            
            <p>Deleting old audit logs will permanently remove them from the system. This action is irreversible.</p>
            
            <form method="POST" action="index.php?controller=audit&action=cleanup" onsubmit="return confirm('Are you sure you want to delete old audit logs? This action cannot be undone!')">
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Delete logs older than (days)</label>
                        <select name="days" class="form-select">
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90" selected>90 days (Recommended)</option>
                            <option value="180">180 days</option>
                            <option value="365">365 days</option>
                        </select>
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Delete Old Logs
                        </button>
                        <a href="index.php?controller=audit&action=index" class="btn btn-secondary ms-2">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>