<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <!-- Welcome Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-speedometer2"></i> Supervisor Dashboard</h2>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            <p><strong><i class="bi bi-building"></i> Assigned Depot:</strong> <?= htmlspecialchars($stats['depot_name'] ?? 'Not Assigned') ?></p>
        </div>
        <div>
            <span class="badge bg-info p-2">Role: Supervisor</span>
            <span class="badge bg-success p-2 ms-2">Depot ID: <?= $depotId ?></span>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white h-100">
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
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Drivers</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_drivers'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-people" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Active Routes</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_routes'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-map" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-dark h-100">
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
    </div>
    
    <!-- Second Row Stats -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-secondary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Available Buses</h6>
                            <h2 class="mb-0"><?= number_format($stats['available_buses'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-dark text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Available Drivers</h6>
                            <h2 class="mb-0"><?= number_format($stats['available_drivers'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-person-check" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-white border h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-muted">Today's Schedules</h6>
                            <h2 class="mb-0"><?= number_format($stats['today_schedules'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-calendar-day" style="font-size: 2rem; color: #17a2b8;"></i>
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
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <a href="index.php?controller=schedule&action=create" class="btn btn-outline-primary w-100">
                                <i class="bi bi-calendar-plus"></i> Create Schedule
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="index.php?controller=fuel&action=create" class="btn btn-outline-warning w-100">
                                <i class="bi bi-fuel-pump"></i> Record Fuel
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="index.php?controller=maintenance&action=create" class="btn btn-outline-danger w-100">
                                <i class="bi bi-tools"></i> Log Maintenance
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="index.php?controller=driver&action=supervisorCreate" class="btn btn-outline-success w-100">
                                <i class="bi bi-person-plus"></i> Add Driver
                            </a>
                        </div>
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
                    <h5><i class="bi bi-bar-chart"></i> Trip Completion Rate</h5>
                </div>
                <div class="card-body text-center">
                    <h1 class="display-1"><?= number_format($stats['completion_rate'] ?? 0, 1) ?>%</h1>
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-success" style="width: <?= $stats['completion_rate'] ?? 0 ?>%">
                            <?= number_format($stats['completion_rate'] ?? 0, 1) ?>% Complete
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-fuel-pump"></i> Fuel Consumption (30 days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="fuelConsumptionChart" height="150"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5><i class="bi bi-clock-history"></i> Today's Schedules</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr><th>Time</th><th>Route</th><th>Bus</th><th>Driver</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($upcomingSchedules ?? [] as $schedule): ?>
                                <tr>
                                    <td><?= date('h:i A', strtotime($schedule['departure_time'])) ?> - <?= date('h:i A', strtotime($schedule['arrival_time'])) ?> </span>
                                    <td><?= htmlspecialchars($schedule['route_name']) ?> </span>
                                    <td><?= $schedule['registration_number'] ?> </span>
                                    <td><?= htmlspecialchars($schedule['driver_name']) ?> </span>
                                    <td><span class="badge bg-info"><?= $schedule['schedule_status'] ?? 'Scheduled' ?></span></span>
                                 </span>
                                <?php endforeach; ?>
                            </tbody>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Fuel Consumption Chart
var fuelCtx = document.getElementById('fuelConsumptionChart').getContext('2d');
new Chart(fuelCtx, {
    type: 'doughnut',
    data: {
        labels: ['Fuel Cost (Rs)', 'Maintenance Cost (Rs)'],
        datasets: [{
            data: [<?= $stats['fuel_cost_30d'] ?? 0 ?>, <?= $stats['maintenance_cost_30d'] ?? 0 ?>],
            backgroundColor: ['#28a745', '#ffc107']
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>