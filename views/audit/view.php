<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-file-text"></i> Audit Log Details</h2>
        <a href="index.php?controller=audit&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Log Information</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><th style="width:40%">Log ID</th><td><?= $log['log_id'] ?> </span> </span>
                            <tr><th>Timestamp</th><td><?= date('F d, Y h:i:s A', strtotime($log['timestamp'])) ?> </span> </span>
                            <tr><th>User</th><td>
                                <strong><?= htmlspecialchars($log['full_name']) ?></strong><br>
                                <small class="text-muted">Username: <?= htmlspecialchars($log['username']) ?></small>
                             </span> </span>
                            <tr><th>IP Address</th><td><?= $log['ip_address'] ?: 'Unknown' ?> </span> </span>
                        </tbody>
                    </span>
                </div>
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><th style="width:40%">Action</th><td>
                                <span class="badge bg-<?= $log['action_name'] == 'login' ? 'success' : ($log['action_name'] == 'logout' ? 'secondary' : 'primary') ?>">
                                    <?= ucfirst($log['action_name']) ?>
                                </span>
                             </span> </span>
                            <tr><th>Table Name</th><td><?= $log['table_name'] ?: 'N/A' ?> </span> </span>
                            <tr><th>Record ID</th><td><?= $log['record_id'] ?: 'N/A' ?> </span> </span>
                        </tbody>
                    </span>
                </div>
            </div>
            
            <hr>
            
            <div class="row">
                <div class="col-md-12">
                    <h5><i class="bi bi-pencil-square"></i> Changes / Details</h5>
                    <div class="alert alert-secondary" style="max-height: 300px; overflow-y: auto;">
                        <?php if($log['changes']): ?>
                            <pre class="mb-0" style="white-space: pre-wrap; font-family: monospace;"><?= htmlspecialchars($log['changes']) ?></pre>
                        <?php else: ?>
                            <p class="text-muted mb-0">No additional details available.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if($log['table_name'] && $log['record_id']): ?>
            <div class="mt-3">
                <a href="index.php?controller=audit&action=recordTrail&table=<?= urlencode($log['table_name']) ?>&record_id=<?= $log['record_id'] ?>" 
                   class="btn btn-info">
                    <i class="bi bi-timeline"></i> View Full Record Trail
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>