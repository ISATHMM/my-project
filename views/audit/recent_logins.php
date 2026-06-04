<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-box-arrow-in-right"></i> Recent Logins</h2>
        <a href="index.php?controller=audit&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Login History</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Full Name</th>
                            <th>IP Address</th>
                            <th>Details</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($recentLogins)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">No login records found</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($recentLogins as $login): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i:s', strtotime($login['timestamp'])) ?> </span>
                                <td><strong><?= htmlspecialchars($login['username']) ?></strong></span>
                                <td><?= htmlspecialchars($login['full_name']) ?> </span>
                                <td><?= $login['ip_address'] ?: 'Unknown' ?> </span>
                                <td><?= htmlspecialchars(substr($login['changes'] ?? '', 0, 50)) ?> </span>
                             </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>