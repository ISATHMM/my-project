<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-journal-text"></i> Audit Logs</h2>
        <div>
            <a href="index.php?controller=audit&action=export&<?= http_build_query($_GET) ?>" class="btn btn-success">
                <i class="bi bi-download"></i> Export to CSV
            </a>
            <a href="index.php?controller=audit&action=cleanup" class="btn btn-danger ms-2">
                <i class="bi bi-trash"></i> Cleanup Old Logs
            </a>
        </div>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter Audit Logs</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="audit">
                <input type="hidden" name="action" value="index">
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
                <div class="col-md-2">
                    <label class="form-label">Action</label>
                    <select name="action_id" class="form-select">
                        <option value="">All Actions</option>
                        <?php foreach($actionTypes as $action): ?>
                            <option value="<?= $action['audit_action_id'] ?>" <?= ($_GET['action_id'] ?? '') == $action['audit_action_id'] ? 'selected' : '' ?>>
                                <?= ucfirst($action['action_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Table</label>
                    <select name="table_name" class="form-select">
                        <option value="">All Tables</option>
                        <?php foreach($tableNames as $table): ?>
                            <?php if($table): ?>
                                <option value="<?= htmlspecialchars($table) ?>" <?= ($_GET['table_name'] ?? '') == $table ? 'selected' : '' ?>>
                                    <?= ucfirst(str_replace('_', ' ', $table)) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Username, changes..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Apply Filters</button>
                    <a href="index.php?controller=audit&action=index" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if(isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Audit Logs Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Audit Log Records</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 5%">ID</th>
                            <th style="width: 15%">Timestamp</th>
                            <th style="width: 12%">User</th>
                            <th style="width: 10%">Action</th>
                            <th style="width: 10%">Table</th>
                            <th style="width: 8%">Record ID</th>
                            <th style="width: 30%">Changes</th>
                            <th style="width: 10%">IP Address</th>
                            <th style="width: 5%">Actions</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($logs)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="bi bi-inbox" style="font-size: 2rem;"></i><br>
                                    No audit logs found
                                </td>
                             </span>
                        <?php else: ?>
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td><?= $log['log_id'] ?> </span>
                                <td><?= date('d/m/Y H:i:s', strtotime($log['timestamp'])) ?> </span>
                                <td>
                                    <?= htmlspecialchars($log['full_name']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($log['username']) ?></small>
                                 </span>
                                <td><span class="badge bg-<?= $log['action_name'] == 'login' ? 'success' : ($log['action_name'] == 'logout' ? 'secondary' : 'primary') ?>">
                                    <?= ucfirst($log['action_name']) ?>
                                </span></span>
                                <td><?= $log['table_name'] ?: '-' ?> </span>
                                <td><?= $log['record_id'] ?: '-' ?> </span>
                                <td>
                                    <small><?= htmlspecialchars(substr($log['changes'] ?? '', 0, 80)) ?><?= strlen($log['changes'] ?? '') > 80 ? '...' : '' ?></small>
                                 </span>
                                <td><?= $log['ip_address'] ?: '-' ?> </span>
                                <td>
                                    <a href="index.php?controller=audit&action=view&id=<?= $log['log_id'] ?>" class="btn btn-sm btn-info" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                 </span>
                             </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if(isset($totalPages) && $totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?controller=audit&action=index&page=<?= $i ?>&user_id=<?= $_GET['user_id'] ?? '' ?>&action_id=<?= $_GET['action_id'] ?? '' ?>&table_name=<?= urlencode($_GET['table_name'] ?? '') ?>&date_from=<?= $_GET['date_from'] ?? '' ?>&date_to=<?= $_GET['date_to'] ?? '' ?>&search=<?= urlencode($_GET['search'] ?? '') ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>