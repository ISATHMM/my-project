<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-person-badge"></i> Login History: <?= htmlspecialchars($user['full_name'] ?? 'User') ?></h2>
        <a href="index.php?controller=audit&action=userSummary" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to User Summary
        </a>
    </div>
    
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Login Records for <?= htmlspecialchars($user['username'] ?? '') ?></h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Timestamp</th>
                            <th>IP Address</th>
                            <th>Details</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($loginHistory)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-4">No login records found for this user</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($loginHistory as $login): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i:s', strtotime($login['timestamp'])) ?> </span>
                                <td><?= $login['ip_address'] ?: 'Unknown' ?> </span>
                                <td><?= htmlspecialchars($login['changes'] ?? '-') ?> </span>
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