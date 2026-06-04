<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-person-badge"></i> Driver Details: <?= htmlspecialchars($driver['driver_name']) ?></h2>
        <div>
            <a href="index.php?controller=driver&action=edit&id=<?= $driver['driver_id'] ?>" class="btn btn-warning">Edit</a>
            <a href="index.php?controller=driver&action=index" class="btn btn-secondary">Back</a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Personal Information</div>
                <div class="card-body">
                    <table class="table">
                        <tr><th style="width:40%">Driver ID:</th><td><?= $driver['driver_id'] ?></td></tr>
                        <tr><th>Full Name:</th><td><?= htmlspecialchars($driver['driver_name']) ?></td></tr>
                        <tr><th>License Number:</th><td><?= htmlspecialchars($driver['license_number']) ?></td></tr>
                        <tr><th>License Expiry:</th><td><?= date('Y-m-d', strtotime($driver['license_expiry_date'])) ?>
                            <?php if(strtotime($driver['license_expiry_date']) < time()): ?>
                                <span class="badge bg-danger ms-2">Expired!</span>
                            <?php endif; ?>
                        </td></tr>
                        <tr><th>Contact Number:</th><td><?= htmlspecialchars($driver['contact_number']) ?></td></tr>
                        <tr><th>Email:</th><td><?= htmlspecialchars($driver['email'] ?? 'N/A') ?></td></tr>
                        <tr><th>Address:</th><td><?= nl2br(htmlspecialchars($driver['address'] ?? 'N/A')) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">Employment Information</div>
                <div class="card-body">
                    <table class="table">
                        <tr><th>Depot:</th><td><?= htmlspecialchars($driver['depot_name'] ?? 'N/A') ?></td></tr>
                        <tr><th>Status:</th>
                            <td><span class="badge bg-<?= $driver['status_name'] == 'available' ? 'success' : 'warning' ?>"><?= ucfirst($driver['status_name']) ?></span>
                         </td></tr>
                        <tr><th>Working Hours:</th><td><?= $driver['working_hours'] ?? 0 ?> hrs</td></tr>
                        <tr><th>Username:</th><td><?= htmlspecialchars($driver['username'] ?? 'N/A') ?></td></tr>
                        <tr><th>Account Status:</th>
                            <td><span class="badge bg-<?= ($driver['is_active'] ?? 0) ? 'success' : 'danger' ?>"><?= ($driver['is_active'] ?? 0) ? 'Active' : 'Inactive' ?></span>
                         </td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Upcoming Schedules -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">Upcoming Schedules</div>
        <div class="card-body">
            <?php if(empty($upcomingSchedules)): ?>
                <p class="text-muted">No upcoming schedules found.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead><tr><th>Date</th><th>Departure</th><th>Route</th><th>Bus</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach($upcomingSchedules as $schedule): ?>
                            <tr>
                                <td><?= $schedule['schedule_date'] ?></td>
                                <td><?= substr($schedule['departure_time'], 0, 5) ?></td>
                                <td><?= htmlspecialchars($schedule['route_name']) ?></td>
                                <td><?= htmlspecialchars($schedule['registration_number']) ?></td>
                                <td><span class="badge bg-info"><?= $schedule['schedule_status'] ?? 'Scheduled' ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>