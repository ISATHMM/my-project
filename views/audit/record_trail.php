<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-timeline"></i> Record Audit Trail</h2>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
    
    <div class="alert alert-info">
        <strong>Table:</strong> <?= ucfirst(str_replace('_', ' ', $tableName)) ?><br>
        <strong>Record ID:</strong> <?= $recordId ?>
    </div>
    
    <?php if($recordDetails): ?>
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Current Record Details</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <tbody>
                        <?php foreach($recordDetails as $key => $value): ?>
                            <?php if(!in_array($key, ['password'])): ?>
                            <tr>
                                <th style="width:30%"><?= ucfirst(str_replace('_', ' ', $key)) ?></th>
                                <td><?= htmlspecialchars($value ?? 'N/A') ?></td>
                             </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Audit Trail History</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Changes</th>
                            <th>IP Address</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($auditTrail)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">No audit trail found for this record</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($auditTrail as $log): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i:s', strtotime($log['timestamp'])) ?> </span>
                                <td>
                                    <strong><?= htmlspecialchars($log['full_name']) ?></strong><br>
                                    <small><?= htmlspecialchars($log['username']) ?></small>
                                 </span>
                                <td><span class="badge bg-<?= $log['action_name'] == 'create' ? 'success' : ($log['action_name'] == 'update' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($log['action_name']) ?>
                                </span></span>
                                <td><small><?= nl2br(htmlspecialchars($log['changes'] ?? '')) ?></small></span>
                                <td><?= $log['ip_address'] ?: '-' ?> </span>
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