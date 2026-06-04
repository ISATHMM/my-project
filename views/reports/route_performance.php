<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-map"></i> Route Performance Report</h2>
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
                <input type="hidden" name="action" value="routePerformanceReport">
                <div class="col-md-4">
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
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">Apply Filters</button>
                    <a href="index.php?controller=report&action=routePerformanceReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6>Total Routes</h6>
                    <h3><?= number_format($report['total_routes'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Avg Completion Rate</h6>
                    <h3><?= number_format($report['avg_completion_rate'] ?? 0, 1) ?>%</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6>Total Distance</h6>
                    <h3><?= number_format(array_sum(array_column($report['routes'] ?? [], 'total_distance')), 0) ?> km</h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Completion Rate Chart -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-bar-chart"></i> Route Completion Rates</h5>
        </div>
        <div class="card-body">
            <canvas id="completionChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Top Performing Routes -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5><i class="bi bi-trophy"></i> Top Performing Routes</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Route Name</th><th>Service Type</th><th>Distance (km)</th><th>Completion Rate</th><th>Avg Delay</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['top_routes'] as $route): ?>
                        <tr>
                            <td><?= htmlspecialchars($route['route_name']) ?> </span>
                            <td><?= $route['service_name'] ?? 'N/A' ?> </span>
                            <td><?= number_format($route['total_distance'], 1) ?> </span>
                            <td><span class="badge bg-success"><?= number_format($route['completion_rate'], 1) ?>%</span></span>
                            <td><?= $route['avg_delay_minutes'] ?? 0 ?> min</span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Bottom Performing Routes -->
    <?php if(!empty($report['bottom_routes'])): ?>
    <div class="card mb-4">
        <div class="card-header bg-danger text-white">
            <h5><i class="bi bi-exclamation-triangle"></i> Routes Needing Improvement</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Route Name</th><th>Service Type</th><th>Distance (km)</th><th>Completion Rate</th><th>Delayed Trips</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['bottom_routes'] as $route): ?>
                        <tr>
                            <td><?= htmlspecialchars($route['route_name']) ?> </span>
                            <td><?= $route['service_name'] ?? 'N/A' ?> </span>
                            <td><?= number_format($route['total_distance'], 1) ?> </span>
                            <td><span class="badge bg-danger"><?= number_format($route['completion_rate'], 1) ?>%</span></span>
                            <td><?= $route['delayed_trips'] ?? 0 ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- All Routes Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-table"></i> All Routes Performance</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Route Name</th><th>Start → End</th><th>Distance</th><th>Schedule</th><th>Completed</th><th>Delayed</th><th>Completion Rate</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['routes'] as $route): ?>
                        <tr>
                            <td><?= htmlspecialchars($route['route_name']) ?> </span>
                            <td><?= htmlspecialchars($route['start_point']) ?> → <?= htmlspecialchars($route['end_point']) ?> </span>
                            <td><?= number_format($route['total_distance'], 1) ?> km</span>
                            <td><?= $route['total_schedules'] ?? 0 ?> </span>
                            <td><?= $route['completed_trips'] ?? 0 ?> </span>
                            <td><?= $route['delayed_trips'] ?? 0 ?> </span>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-<?= ($route['completion_rate'] ?? 0) >= 80 ? 'success' : (($route['completion_rate'] ?? 0) >= 50 ? 'warning' : 'danger') ?>" 
                                         style="width: <?= $route['completion_rate'] ?? 0 ?>%">
                                        <?= number_format($route['completion_rate'] ?? 0, 1) ?>%
                                    </div>
                                </div>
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
        <a href="index.php?controller=report&action=export&type=route_performance&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Completion Rate Chart
var completionCtx = document.getElementById('completionChart').getContext('2d');
var routeData = <?= json_encode($report['routes'] ?? []) ?>;
new Chart(completionCtx, {
    type: 'bar',
    data: {
        labels: routeData.map(r => r.route_name.substring(0, 20) + (r.route_name.length > 20 ? '...' : '')),
        datasets: [{
            label: 'Completion Rate (%)',
            data: routeData.map(r => r.completion_rate || 0),
            backgroundColor: routeData.map(r => (r.completion_rate || 0) >= 80 ? '#28a745' : ((r.completion_rate || 0) >= 50 ? '#ffc107' : '#dc3545')),
            borderRadius: 5
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { max: 100, title: { display: true, text: 'Completion Rate (%)' } } }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>