<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <!-- Welcome Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="bi bi-speedometer2"></i> Driver Dashboard</h2>
            <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
        </div>
        <div>
            <span class="badge bg-primary p-2">Role: Driver</span>
            <span class="badge bg-info p-2 ms-2">Status: <?= ucfirst($driver['status_name'] ?? 'Available') ?></span>
        </div>
    </div>
    
    <!-- Driver Info Card -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-person-badge"></i> Your Information</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong>Depot:</strong> <?= htmlspecialchars($driver['depot_name'] ?? 'Not Assigned') ?>
                </div>
                <div class="col-md-3">
                    <strong>License Number:</strong> <?= $driver['license_number'] ?? 'N/A' ?>
                </div>
                <div class="col-md-3">
                    <strong>Working Hours:</strong> <?= $driver['working_hours'] ?? 0 ?> hrs
                </div>
                <div class="col-md-3">
                    <strong>Contact:</strong> <?= $driver['contact_number'] ?? 'N/A' ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body text-center">
                    <h6>Total Trips</h6>
                    <h2 class="mb-0"><?= number_format($stats['total_trips'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <h6>Completed Trips</h6>
                    <h2 class="mb-0"><?= number_format($stats['completed_trips'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body text-center">
                    <h6>On Time Rate</h6>
                    <h2 class="mb-0"><?= number_format($stats['on_time_rate'] ?? 0, 1) ?>%</h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center">
                    <h6>Completion Rate</h6>
                    <h2 class="mb-0"><?= number_format($stats['completion_rate'] ?? 0, 1) ?>%</h2>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Current Trip Alert -->
    <?php if($currentTrip): ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <strong>Current Trip:</strong> You are currently on trip #<?= $currentTrip['trip_id'] ?> - Route: <?= htmlspecialchars($currentTrip['route_name']) ?>
        <a href="index.php?controller=trip&action=updateStatusForm&id=<?= $currentTrip['trip_id'] ?>" class="btn btn-sm btn-warning float-end">
            Update Status
        </a>
    </div>
    <?php endif; ?>
    
    <!-- Today's Schedule -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-calendar-day"></i> Today's Schedule (<?= date('F d, Y') ?>)</h5>
        </div>
        <div class="card-body">
            <?php if($todaySchedules): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr><th>Departure</th><th>Arrival</th><th>Route</th><th>Bus</th><th>From → To</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($todaySchedules as $sch): ?>
                            <tr>
                                <td><span class="fw-bold"><?= date('h:i A', strtotime($sch['departure_time'])) ?></span> </span>
                                <td><?= date('h:i A', strtotime($sch['arrival_time'])) ?> </span>
                                <td><?= htmlspecialchars($sch['route_name']) ?> </span>
                                <td><?= $sch['registration_number'] ?> </span>
                                <td><?= htmlspecialchars($sch['start_point']) ?> → <?= htmlspecialchars($sch['end_point']) ?> </span>
                                <td>
                                    <a href="index.php?controller=trip&action=updateStatusForm&schedule_id=<?= $sch['schedule_id'] ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-play-circle"></i> Start Trip
                                    </a>
                                 </span>
                             </span>
                            <?php endforeach; ?>
                        </tbody>
                    </span>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No schedules assigned for today. Enjoy your day off!</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Upcoming Schedules -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0"><i class="bi bi-calendar-week"></i> Upcoming Schedules</h5>
        </div>
        <div class="card-body">
            <?php if($upcomingSchedules): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr><th>Date</th><th>Departure</th><th>Route</th><th>Bus</th><th>From → To</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($upcomingSchedules as $sch): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($sch['schedule_date'])) ?> </span>
                                <td><?= date('h:i A', strtotime($sch['departure_time'])) ?> - <?= date('h:i A', strtotime($sch['arrival_time'])) ?> </span>
                                <td><?= htmlspecialchars($sch['route_name']) ?> </span>
                                <td><?= $sch['registration_number'] ?> </span>
                                <td><?= htmlspecialchars($sch['start_point']) ?> → <?= htmlspecialchars($sch['end_point']) ?> </span>
                             </span>
                            <?php endforeach; ?>
                        </tbody>
                    </span>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No upcoming schedules.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Recent Trip History -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Trip History</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Route</th><th>Bus</th><th>Status</th><th>Delay Reason</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($tripHistory as $trip): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($trip['schedule_date'])) ?> </span>
                            <td><?= htmlspecialchars($trip['route_name']) ?> </span>
                            <td><?= $trip['registration_number'] ?> </span>
                            <td>
                                <span class="badge bg-<?= $trip['trip_status'] == 'completed' ? 'success' : ($trip['trip_status'] == 'delayed' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($trip['trip_status']) ?>
                                </span>
                             </span>
                            <td><?= $trip['delay_reason'] ?? '-' ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>