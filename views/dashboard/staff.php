<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <!-- Welcome Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-speedometer2"></i> Staff Dashboard</h2>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            <p><strong><i class="bi bi-building"></i> Assigned Depot:</strong> <?= htmlspecialchars($stats['depot_name'] ?? 'Not Assigned') ?></p>
        </div>
        <div>
            <span class="badge bg-primary p-2">Role: Staff</span>
            <span class="badge bg-info p-2 ms-2">Depot ID: <?= $depotId ?? 'N/A' ?></span>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Total Routes</h6>
                            <h2 class="mb-0"><?= number_format($stats['total_routes'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-map" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white h-100">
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
            <div class="card bg-info text-white h-100">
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
            <div class="card bg-warning text-dark h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title">Today's Schedules</h6>
                            <h2 class="mb-0"><?= number_format($stats['active_schedules'] ?? 0) ?></h2>
                        </div>
                        <i class="bi bi-calendar-day" style="font-size: 2rem;"></i>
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
                            <a href="index.php?controller=report&action=index" class="btn btn-outline-success w-100">
                                <i class="bi bi-graph-up"></i> View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Pending Tasks -->
    <?php if(!empty($pendingTasks)): ?>
    <div class="card mb-4">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Pending Tasks</h5>
        </div>
        <div class="card-body">
            <div class="list-group">
                <?php foreach($pendingTasks as $task): ?>
                    <div class="list-group-item list-group-item-<?= $task['priority'] == 'high' ? 'danger' : ($task['priority'] == 'medium' ? 'warning' : 'info') ?>">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= htmlspecialchars($task['title']) ?></strong>
                                <p class="mb-0 small"><?= htmlspecialchars($task['description']) ?></p>
                            </div>
                            <a href="<?= $task['link'] ?>" class="btn btn-sm btn-primary">View</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Today's Schedules -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-calendar-day"></i> Today's Schedules (<?= date('F d, Y') ?>)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Departure</th><th>Arrival</th><th>Route</th><th>Bus</th><th>Driver</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($todaySchedules as $schedule): ?>
                        <tr>
                            <td><?= date('h:i A', strtotime($schedule['departure_time'])) ?> </span>
                            <td><?= date('h:i A', strtotime($schedule['arrival_time'])) ?> </span>
                            <td><?= htmlspecialchars($schedule['route_name']) ?> </span>
                            <td><?= $schedule['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($schedule['driver_name']) ?> </span>
                            <td><span class="badge bg-info"><?= $schedule['schedule_status'] ?? 'Scheduled' ?></span></span>
                            <td>
                                <a href="index.php?controller=schedule&action=view&id=<?= $schedule['schedule_id'] ?>" 
                                   class="btn btn-sm btn-primary">View</a>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Recent Schedules -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Schedules</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Departure</th><th>Route</th><th>Bus</th><th>Driver</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentSchedules as $schedule): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($schedule['schedule_date'])) ?> </span>
                            <td><?= date('h:i A', strtotime($schedule['departure_time'])) ?> - <?= date('h:i A', strtotime($schedule['arrival_time'])) ?> </span>
                            <td><?= htmlspecialchars($schedule['route_name']) ?> </span>
                            <td><?= $schedule['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($schedule['driver_name']) ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>