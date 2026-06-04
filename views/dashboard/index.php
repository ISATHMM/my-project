<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Overview</h2>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Buses</h5>
                    <h2 class="mb-0"><?= number_format($stats['total_buses'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Active Routes</h5>
                    <h2 class="mb-0"><?= number_format($stats['active_routes'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Total Drivers</h5>
                    <h2 class="mb-0"><?= number_format($stats['total_drivers'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Today's Trips</h5>
                    <h2 class="mb-0"><?= number_format($stats['today_trips'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Alerts Section -->
    <?php if (!empty($alerts)): ?>
    <div class="card mb-4">
        <div class="card-header bg-danger text-white">
            <i class="bi bi-exclamation-triangle"></i> System Alerts
        </div>
        <div class="card-body">
            <?php foreach ($alerts as $alert): ?>
                <div class="alert alert-<?= $alert['type'] ?> alert-dismissible fade show">
                    <strong><?= htmlspecialchars($alert['title']) ?>:</strong> <?= htmlspecialchars($alert['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Trips Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <i class="bi bi-clock-history"></i> Recent Trips
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr><th>Date</th><th>Route</th><th>Bus</th><th>Driver</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentTrips)): ?>
                            <?php foreach ($recentTrips as $trip): ?>
                            <tr>
                                <td><?= htmlspecialchars($trip['schedule_date']) ?></td>
                                <td><?= htmlspecialchars($trip['route_name']) ?></td>
                                <td><?= htmlspecialchars($trip['registration_number']) ?></td>
                                <td><?= htmlspecialchars($trip['driver_name']) ?></td>
                                <td><span class="badge bg-<?= $trip['trip_status_id'] == 4 ? 'success' : ($trip['trip_status_id'] == 3 ? 'warning' : 'info') ?>"><?= $trip['trip_status'] ?></span></td>
                                <td><a href="index.php?controller=trip&action=view&id=<?= $trip['trip_id'] ?>" class="btn btn-sm btn-info">View</a></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">No recent trips found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>