<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-people"></i> User Activity Summary</h2>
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
                <input type="hidden" name="action" value="userSummary">
                <div class="col-md-3">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-select">
                        <option value="">All Users</option>
                        <?php foreach($users as $user): ?>
                            <option value="<?= $user['user_id'] ?>" <?= ($_GET['user_id'] ?? '') == $user['user_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($user['full_name'] . ' (' . $user['username'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $_GET['start_date'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $_GET['end_date'] ?? '' ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- User Activity Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> User Activity Summary</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>User</th>
                            <th class="text-end">Logins</th>
                            <th class="text-end">Logouts</th>
                            <th class="text-end">Creates</th>
                            <th class="text-end">Updates</th>
                            <th class="text-end">Deletes</th>
                            <th class="text-end">Views</th>
                            <th class="text-end">Exports</th>
                            <th class="text-end">Total</th>
                            <th>First Action</th>
                            <th>Last Action</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($userSummary)): ?>
                            <tr>
                                <td colspan="11" class="text-center py-4">No activity found</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($userSummary as $user): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($user['full_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($user['username']) ?></small>
                                 </span>
                                <td class="text-end"><?= number_format($user['login_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['logout_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['create_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['update_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['delete_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['view_count']) ?> </span>
                                <td class="text-end"><?= number_format($user['export_count']) ?> </span>
                                <td class="text-end"><strong><?= number_format($user['total_actions']) ?></strong></span>
                                <td><?= date('d/m/Y H:i', strtotime($user['first_action'])) ?> </span>
                                <td><?= date('d/m/Y H:i', strtotime($user['last_action'])) ?> </span>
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