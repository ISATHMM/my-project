<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-check2-circle"></i> Trip Completion Report</h2>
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
                <input type="hidden" name="action" value="tripCompletionReport">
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
                    <a href="index.php?controller=report&action=tripCompletionReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6>Total Trips</h6>
                    <h3><?= number_format($report['statistics']['total_trips'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Completed</h6>
                    <h3><?= number_format($report['statistics']['completed'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h6>Delayed</h6>
                    <h3><?= number_format($report['statistics']['delayed'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h6>Cancelled</h6>
                    <h3><?= number_format($report['statistics']['cancelled'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Completion Rate -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-speedometer2"></i> Overall Completion Rate</h5>
        </div>
        <div class="card-body text-center">
            <h1 class="display-1"><?= number_format($report['completion_rate'] ?? 0, 1) ?>%</h1>
            <div class="progress" style="height: 30px;">
                <div class="progress-bar bg-success" style="width: <?= $report['completion_rate'] ?? 0 ?>%">
                    <?= number_format($report['completion_rate'] ?? 0, 1) ?>% Complete
                </div>
            </div>
        </div>
    </div>
    
    <!-- Daily Trip Trends -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-graph-up"></i> Daily Trip Trends (Last 7 Days)</h5>
        </div>
        <div class="card-body">
            <canvas id="dailyTrends" height="80"></canvas>
        </div>
    </div>
    
    <!-- Recent Trips -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-clock-history"></i> Recent Trips</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Route</th><th>Bus</th><th>Driver</th><th>Status</th><th>Delay Reason</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['recent_trips'] as $trip): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($trip['schedule_date'])) ?> </span>
                            <td><?= htmlspecialchars($trip['route_name']) ?> </span>
                            <td><?= $trip['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($trip['driver_name']) ?> </span>
                            <td>
                                <span class="badge bg-<?= $trip['trip_status'] == 'completed' ? 'success' : ($trip['trip_status'] == 'delayed' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($trip['trip_status']) ?>
                                </span>
                             </span>
                            <td><?= htmlspecialchars($trip['delay_reason'] ?? '-') ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end">
        <a href="index.php?controller=report&action=export&type=trip_completion&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Trends Chart
var dailyCtx = document.getElementById('dailyTrends').getContext('2d');
var dailyData = <?= json_encode($report['daily_trends'] ?? []) ?>;
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: dailyData.map(d => d.date),
        datasets: [
            { label: 'Completed', data: dailyData.map(d => d.completed), borderColor: 'green', fill: false },
            { label: 'Delayed', data: dailyData.map(d => d.delayed), borderColor: 'orange', fill: false },
            { label: 'Cancelled', data: dailyData.map(d => d.cancelled), borderColor: 'red', fill: false }
        ]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>