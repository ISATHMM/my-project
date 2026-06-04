<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-people"></i> Driver Performance Report</h2>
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
                <input type="hidden" name="action" value="driverPerformanceReport">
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
                    <a href="index.php?controller=report&action=driverPerformanceReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Performance Chart -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-bar-chart"></i> Driver Performance Rankings</h5>
        </div>
        <div class="card-body">
            <canvas id="performanceChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Top Performers -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5><i class="bi bi-trophy"></i> Top Performing Drivers</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Driver Name</th><th>License No</th><th>Depot</th><th>Total Trips</th><th>Completed</th><th>On Time</th><th>Completion Rate</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach(array_slice($driverPerformance, 0, 10) as $driver): ?>
                        <tr class="<?= $driver['completion_rate'] >= 90 ? 'table-success' : '' ?>">
                            <td><?= htmlspecialchars($driver['driver_name']) ?></td>
                            <td><?= htmlspecialchars($driver['license_number']) ?></td>
                            <td><?= $driver['depot_id'] ?></td>
                            <td><?= $driver['total_trips'] ?></td>
                            <td><?= $driver['completed_trips'] ?></td>
                            <td><?= $driver['on_time_trips'] ?></td>
                            <td>
                                <span class="badge bg-<?= $driver['completion_rate'] >= 90 ? 'success' : ($driver['completion_rate'] >= 70 ? 'warning' : 'danger') ?>">
                                    <?= number_format($driver['completion_rate'], 1) ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- All Drivers Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-table"></i> All Drivers Performance</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Driver Name</th><th>License No</th><th>Depot</th><th>Total Trips</th><th>Completed</th><th>Delayed</th><th>Cancelled</th><th>On Time Rate</th><th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($driverPerformance as $driver): ?>
                        <tr>
                            <td><?= htmlspecialchars($driver['driver_name']) ?></td>
                            <td><?= htmlspecialchars($driver['license_number']) ?></td>
                            <td><?= $driver['depot_id'] ?></td>
                            <td><?= $driver['total_trips'] ?></td>
                            <td><?= $driver['completed_trips'] ?></td>
                            <td><span class="text-warning"><?= $driver['delayed_trips'] ?></span></td>
                            <td><span class="text-danger"><?= $driver['cancelled_trips'] ?? 0 ?></span></td>
                            <td>
                                <div class="progress" style="height: 5px;">
                                    <div class="progress-bar bg-success" style="width: <?= $driver['on_time_rate'] ?>%"></div>
                                </div>
                                <small><?= number_format($driver['on_time_rate'], 1) ?>%</small>
                             </span>
                            <td>
                                <div class="progress" style="height: 5px;">
                                    <div class="progress-bar bg-<?= $driver['completion_rate'] >= 90 ? 'success' : ($driver['completion_rate'] >= 70 ? 'warning' : 'danger') ?>" 
                                         style="width: <?= $driver['completion_rate'] ?>%"></div>
                                </div>
                                <small><?= number_format($driver['completion_rate'], 1) ?>%</small>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end mt-4">
        <a href="index.php?controller=report&action=export&type=driver_performance&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Performance Chart
var perfCtx = document.getElementById('performanceChart').getContext('2d');
var perfData = <?= json_encode(array_slice($driverPerformance, 0, 15)) ?>;
new Chart(perfCtx, {
    type: 'bar',
    data: {
        labels: perfData.map(d => d.driver_name.substring(0, 15) + (d.driver_name.length > 15 ? '...' : '')),
        datasets: [
            { label: 'Completion Rate (%)', data: perfData.map(d => d.completion_rate), backgroundColor: '#28a745', borderRadius: 5 },
            { label: 'On Time Rate (%)', data: perfData.map(d => d.on_time_rate), backgroundColor: '#17a2b8', borderRadius: 5 }
        ]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { max: 100, title: { display: true, text: 'Percentage (%)' } } }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>