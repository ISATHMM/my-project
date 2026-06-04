<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-tools"></i> Maintenance Report</h2>
        <a href="index.php?controller=report&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Reports
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5><i class="bi bi-funnel"></i> Filter Reports</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="report">
                <input type="hidden" name="action" value="maintenanceReport">
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $_GET['start_date'] ?? date('Y-m-01') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $_GET['end_date'] ?? date('Y-m-t') ?>">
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
                    <a href="index.php?controller=report&action=maintenanceReport" class="btn btn-secondary w-100">Reset</a>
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
                    <h3><?= number_format($report['summary']['total_maintenance'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Total Cost</h6>
                    <h3>Rs <?= number_format($report['summary']['total_cost'] ?? 0, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6>Avg Cost</h6>
                    <h3>Rs <?= number_format($report['summary']['avg_cost'] ?? 0, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h6>Routine vs Corrective</h6>
                    <h3><?= $report['routine_vs_corrective']['routine'] ?? 0 ?> / <?= $report['routine_vs_corrective']['corrective'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Maintenance by Type -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-pie-chart"></i> Maintenance by Type</h5>
        </div>
        <div class="card-body">
            <canvas id="maintenanceByType" height="80"></canvas>
        </div>
    </div>
    
    <!-- Monthly Trends -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-calendar-month"></i> Monthly Maintenance Trends</h5>
        </div>
        <div class="card-body">
            <canvas id="monthlyTrends" height="80"></canvas>
        </div>
    </div>
    
    <!-- Upcoming Maintenance -->
    <?php if(!empty($report['upcoming_maintenance'])): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5><i class="bi bi-clock"></i> Upcoming Maintenance (Next 30 Days)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Depot</th><th>Maintenance Type</th><th>Next Due</th><th>Days Left</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['upcoming_maintenance'] as $m): ?>
                        <tr>
                            <td><?= $m['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($m['depot_name']) ?> </span>
                            <td><?= str_replace('_', ' ', ucfirst($m['maintenance_type'])) ?> </span>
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
    
    <!-- Overdue Maintenance Alert -->
    <?php if(!empty($report['overdue_maintenance'])): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong><?= count($report['overdue_maintenance']) ?> maintenance tasks are overdue!</strong>
        Immediate attention required.
    </div>
    <?php endif; ?>
    
    <!-- Export Button -->
    <div class="text-end">
        <a href="index.php?controller=report&action=export&type=maintenance&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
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
        labels: typeData.map(t => t.type_name.replace('_', ' ')),
        datasets: [{ data: typeData.map(t => t.count), backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6f42c1'] }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Monthly Trends Chart
var monthlyCtx = document.getElementById('monthlyTrends').getContext('2d');
var monthlyData = <?= json_encode($report['monthly_trends'] ?? []) ?>;
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(m => m.month_name),
        datasets: [
            { label: 'Total Cost (Rs)', data: monthlyData.map(m => m.total_cost), borderColor: 'red', fill: false },
            { label: 'Maintenance Count', data: monthlyData.map(m => m.total_maintenance), borderColor: 'blue', fill: false }
        ]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>