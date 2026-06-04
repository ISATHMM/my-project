<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <!-- Welcome Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-speedometer2"></i> Admin Dashboard</h2>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
        </div>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-calendar"></i> <?= date('F d, Y') ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="#"><i class="bi bi-download"></i> Export Report</a>
                <a class="dropdown-item" href="#"><i class="bi bi-printer"></i> Print Dashboard</a>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Users</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_users'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-people" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Active Depots</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_depots'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-building" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Buses</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_buses'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-bus-front" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Drivers</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_drivers'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-person-badge" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Second Row Stats -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-danger text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Delayed Trips</h6>
                            <h2 class="mb-0"><?= number_format($stats['delayed_trips'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-clock-history" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-secondary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Active Trips</h6>
                            <h2 class="mb-0"><?= number_format($stats['active_trips'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-play-circle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-dark text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Completion Rate</h6>
                            <h2 class="mb-0"><?= number_format($stats['completion_rate'] ?? 0, 1) ?>%</h2>
                        </div>
                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-white border h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Unread Notifications</h6>
                            <h2 class="mb-0"><?= number_format($stats['unread_notifications'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-bell" style="font-size: 2rem; color: #ffc107;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-graph-up"></i> Trip Trends (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="tripTrendsChart" height="200"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-speedometer2"></i> Fuel Efficiency (km/L)</h5>
                </div>
                <div class="card-body">
                    <canvas id="fuelEfficiencyChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity Row -->
    <div class="row">
        <div class="col-md-7 mb-3">
            <div class="card h-100">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-clock-history"></i> Recent Trips</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Route</th><th>Bus</th><th>Driver</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentTrips ?? [] as $trip): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($trip['schedule_date'])) ?> </span>
                                    <td><?= htmlspecialchars($trip['route_name']) ?> </span>
                                    <td><?= $trip['registration_number'] ?> </span>
                                    <td><?= htmlspecialchars($trip['driver_name']) ?> </span>
                                    <td><span class="badge bg-<?= $trip['trip_status'] == 'completed' ? 'success' : ($trip['trip_status'] == 'delayed' ? 'warning' : 'info') ?>"><?= ucfirst($trip['trip_status']) ?></span></span>
                                 </span>
                                <?php endforeach; ?>
                            </tbody>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <div class="card h-100">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-exclamation-triangle"></i> System Alerts</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($alerts)): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> No active alerts. System is healthy!
                        </div>
                    <?php else: ?>
                        <?php foreach($alerts as $alert): ?>
                            <div class="alert alert-<?= $alert['type'] ?> mb-2">
                                <i class="bi bi-<?= $alert['icon'] ?>"></i>
                                <strong><?= $alert['title'] ?>:</strong> <?= $alert['message'] ?>
                                <?php if(isset($alert['link'])): ?>
                                    <a href="<?= $alert['link'] ?>" class="float-end">View →</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Trip Trends Chart
var tripCtx = document.getElementById('tripTrendsChart').getContext('2d');
var tripData = <?= json_encode($tripTrends ?? []) ?>;
new Chart(tripCtx, {
    type: 'line',
    data: {
        labels: tripData.labels || [],
        datasets: [
            { label: 'Completed', data: tripData.completed || [], borderColor: '#28a745', fill: false },
            { label: 'Delayed', data: tripData.delayed || [], borderColor: '#ffc107', fill: false },
            { label: 'Cancelled', data: tripData.cancelled || [], borderColor: '#dc3545', fill: false }
        ]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Fuel Efficiency Chart
var fuelCtx = document.getElementById('fuelEfficiencyChart').getContext('2d');
var fuelData = <?= json_encode($fuelTrends ?? []) ?>;
new Chart(fuelCtx, {
    type: 'bar',
    data: {
        labels: fuelData.map(f => f.month_name),
        datasets: [{
            label: 'Fuel Efficiency (km/L)',
            data: fuelData.map(f => f.avg_efficiency || 0),
            backgroundColor: '#17a2b8'
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>