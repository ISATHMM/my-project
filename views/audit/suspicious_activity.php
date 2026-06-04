<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-shield-exclamation"></i> Suspicious Activity Report</h2>
        <a href="index.php?controller=audit&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="audit">
                <input type="hidden" name="action" value="suspiciousActivity">
                <div class="col-md-3">
                    <label class="form-label">Time Period (hours)</label>
                    <select name="hours" class="form-select">
                        <option value="24" <?= ($_GET['hours'] ?? 24) == 24 ? 'selected' : '' ?>>Last 24 hours</option>
                        <option value="48" <?= ($_GET['hours'] ?? 24) == 48 ? 'selected' : '' ?>>Last 48 hours</option>
                        <option value="72" <?= ($_GET['hours'] ?? 24) == 72 ? 'selected' : '' ?>>Last 72 hours</option>
                        <option value="168" <?= ($_GET['hours'] ?? 24) == 168 ? 'selected' : '' ?>>Last 7 days</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- High Volume Activity -->
    <?php if(!empty($highVolumeActivity)): ?>
    <div class="card mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-graph-up"></i> High Volume Activity (Last <?= $hours ?> hours)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>User</th>
                            <th>Action</th>
                            <th class="text-end">Count</th>
                            <th>First Action</th>
                            <th>Last Action</th>
                            <th>Status</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php foreach($highVolumeActivity as $activity): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($activity['full_name']) ?></strong><br>
                                <small><?= htmlspecialchars($activity['username']) ?></small>
                             </span>
                            <td><?= ucfirst($activity['action_name']) ?> </span>
                            <td class="text-end"><?= number_format($activity['action_count']) ?> </span>
                            <td><?= date('d/m/Y H:i', strtotime($activity['first_action'])) ?> </span>
                            <td><?= date('d/m/Y H:i', strtotime($activity['last_action'])) ?> </span>
                            <td>
                                <span class="badge bg-danger">Suspicious</span>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Suspicious Users List -->
    <?php if(!empty($suspiciousUsers)): ?>
    <div class="card border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-person-exclamation"></i> Users with Suspicious Activity</h5>
        </div>
        <div class="card-body">
            <div class="list-group">
                <?php foreach($suspiciousUsers as $user): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($user['full_name']) ?></strong><br>
                                <small>Username: <?= htmlspecialchars($user['username']) ?></small>
                            </div>
                            <a href="index.php?controller=audit&action=userLoginHistory&user_id=<?= $user['user_id'] ?>" class="btn btn-sm btn-info">
                                <i class="bi bi-eye"></i> View Activity
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i> No suspicious activity detected in the selected time period.
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>