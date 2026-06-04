<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up"></i> Maintenance Report</h2>
        <div>
            <a href="index.php?controller=maintenance&action=export&<?= http_build_query($_GET) ?>" class="btn btn-success">
                <i class="bi bi-download"></i> Export to CSV
            </a>
            <a href="index.php?controller=report&action=index" class="btn btn-secondary ms-2">
                <i class="bi bi-arrow-left"></i> Back to Reports
            </a>
        </div>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5><i class="bi bi-funnel"></i> Filter Report</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="maintenance">
                <input type="hidden" name="action" value="report">
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="date_from" class="form-control" value="<?= $_GET['date_from'] ?? date('Y-m-01') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? date('Y-m-t') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Depot</label>
                    <select name="depot_id" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $depot): ?>
                            <option value="<?= $depot['depot_id'] ?>" <?= ($_GET['depot_id'] ?? '') == $depot['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($depot['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">Apply Filters</button>
                    <a href="index.php?controller=maintenance&action=report" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6>Total Maintenance</h6>
                    <h2><?= number_format($report['summary']['total_maintenance'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Total Cost</h6>
                    <h2>Rs <?= number_format($report['summary']['total_cost'] ?? 0, 2) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6>Avg Cost</h6>
                    <h2>Rs <?= number_format($report['summary']['avg_cost'] ?? 0, 2) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h6>Routine vs Corrective</h6>
                    <h2><?= $report['routine_vs_corrective']['routine'] ?? 0 ?> / <?= $report['routine_vs_corrective']['corrective'] ?? 0 ?></h2>
                    <small><?= $report['routine_vs_corrective']['routine_percentage'] ?? 0 ?>% Routine</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Maintenance by Type Chart -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-pie-chart"></i> Maintenance by Type</h5>
        </div>
        <div class="card-body">
            <canvas id="maintenanceByType" height="100"></canvas>
        </div>
    </div>
    
    <!-- Maintenance by Type Table -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-table"></i> Breakdown by Maintenance Type</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Type</th>
                            <th class="text-end">Count</th>
                            <th class="text-end">Total Cost (Rs)</th>
                            <th class="text-end">Avg Cost (Rs)</th>
                            <th class="text-end">Min Cost (Rs)</th>
                            <th class="text-end">Max Cost (Rs)</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php foreach($report['by_type'] as $type): ?>
                        <tr>
                            <td><?= ucfirst(str_replace('_', ' ', $type['type_name'])) ?> </span>
                            <td class="text-end"><?= number_format($type['count']) ?> </span>
                            <td class="text-end"><?= number_format($type['total_cost'], 2) ?> </span>
                            <td class="text-end"><?= number_format($type['avg_cost'], 2) ?> </span>
                            <td class="text-end"><?= number_format($type['min_cost'], 2) ?> </span>
                            <td class="text-end"><?= number_format($type['max_cost'], 2) ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Overdue Maintenance Alert -->
    <?php if(!empty($report['overdue_maintenance'])): ?>
    <div class="card mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h5><i class="bi bi-exclamation-triangle"></i> Overdue Maintenance (<?= count($report['overdue_maintenance']) ?> tasks)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Depot</th><th>Type</th><th>Due Date</th><th>Days Overdue</th> </span>
                    </thead>
                    <tbody>
                        <?php foreach($report['overdue_maintenance'] as $m): ?>
                        <tr>
                            <td><?= $m['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($m['depot_name']) ?> </span>
                            <td><?= ucfirst(str_replace('_', ' ', $m['maintenance_type'])) ?> </span>
                            <td><?= date('d/m/Y', strtotime($m['next_maintenance_due'])) ?> </span>
                            <td><span class="badge bg-danger"><?= ceil((time() - strtotime($m['next_maintenance_due'])) / 86400) ?> days</span></span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Upcoming Maintenance -->
    <?php if(!empty($report['upcoming_maintenance'])): ?>
    <div class="card mb-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5><i class="bi bi-clock"></i> Upcoming Maintenance (Next 30 days)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Depot</th><th>Type</th><th>Due Date</th><th>Days Left</th> </span>
                    </thead>
                    <tbody>
                        <?php foreach($report['upcoming_maintenance'] as $m): ?>
                        <tr>
                            <td><?= $m['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($m['depot_name']) ?> </span>
                            <td><?= ucfirst(str_replace('_', ' ', $m['maintenance_type'])) ?> </span>
                            <td><?= date('d/m/Y', strtotime($m['next_maintenance_due'])) ?> </span>
                            <td><?= ceil((strtotime($m['next_maintenance_due']) - time()) / 86400) ?> days</span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recommendations -->
    <div class="card">
        <div class="card-header bg-success text-white">
            <h5><i class="bi bi-lightbulb"></i> Recommendations</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach($report['recommendations'] as $rec): ?>
                <div class="col-md-6 mb-3">
                    <div class="alert alert-<?= $rec['priority'] == 'Critical' ? 'danger' : ($rec['priority'] == 'High' ? 'danger' : ($rec['priority'] == 'Medium' ? 'warning' : 'info')) ?>">
                        <strong><?= $rec['title'] ?></strong>
                        <p class="mb-0 small"><?= $rec['message'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Maintenance by Type Chart
var typeCtx = document.getElementById('maintenanceByType').getContext('2d');
var typeData = <?= json_encode($report['by_type'] ?? []) ?>;
new Chart(typeCtx, {
    type: 'pie',
    data: {
        labels: typeData.map(t => t.type_name.replace(/_/g, ' ')),
        datasets: [{
            data: typeData.map(t => t.count),
            backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1', '#fd7e14']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>