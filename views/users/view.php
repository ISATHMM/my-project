<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-person-badge"></i> User Details: <?= htmlspecialchars($user['full_name']) ?></h2>
        <div>
            <a href="index.php?controller=user&action=edit&id=<?= $user['user_id'] ?>" class="btn btn-warning">Edit</a>
            <a href="index.php?controller=user&action=resetPasswordForm&id=<?= $user['user_id'] ?>" class="btn btn-secondary">Reset Password</a>
            <?php if(!($user['role_name'] == 'admin' && $adminCount <= 1 && $user['is_active'] == 1)): ?>
                <a href="index.php?controller=user&action=hardDelete&id=<?= $user['user_id'] ?>" class="btn btn-danger" onclick="return confirm('Permanently delete this user?')">Delete</a>
            <?php endif; ?>
            <a href="index.php?controller=user&action=index" class="btn btn-secondary">Back</a>
        </div>
    </div>
    
    <?php if(isset($resetPassword)): ?>
        <div class="alert alert-success">
            <strong>Password Reset Successful!</strong><br>
            New Password: <strong><?= $resetPassword ?></strong>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Account Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr><th style="width:40%">User ID</th><td><?= $user['user_id'] ?> </span> </span>
                        <tr><th>Username</th><td><?= htmlspecialchars($user['username']) ?> </span> </span>
                        <tr><th>Full Name</th><td><?= htmlspecialchars($user['full_name']) ?> </span> </span>
                        <tr><th>Email</th><td><?= htmlspecialchars($user['email']) ?> </span> </span>
                        <tr><th>Contact Number</th><td><?= $user['contact_number'] ?? 'N/A' ?> </span> </span>
                        <tr><th>Role</th><td><span class="badge bg-primary"><?= ucfirst($user['role_name']) ?></span></span> </span>
                        <tr><th>Assigned Depot</th><td><?= htmlspecialchars($user['depot_name'] ?? 'N/A') ?> </span> </span>
                        <tr><th>Status</th><td><?= $user['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-danger">Inactive</span>' ?> </span> </span>
                        <tr><th>Theme Preference</th><td><?= ucfirst($user['theme_preference']) ?> </span> </span>
                        <tr><th>Joined Date</th><td><?= $user['created_at'] ?> </span> </span>
                        <tr><th>Last Updated</th><td><?= $user['updated_at'] ?> </span> </span>
                    </span>
                </div>
            </div>
        </div>
        
        <?php if($user['role_name'] == 'driver' && $driverDetails): ?>
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-truck"></i> Driver License & Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr><th style="width:40%">License Number</th><td><?= $driverDetails['license_number'] ?? 'Not provided' ?> </span> </span>
                        <tr><th>License Expiry Date</th><td><?= $driverDetails['license_expiry_date'] ?? 'Not provided' ?> </span> </span>
                        <tr><th>License Status</th>
                            <td>
                                <?php if($driverDetails['license_expiry_date']): ?>
                                    <?php 
                                    $days_left = (strtotime($driverDetails['license_expiry_date']) - time()) / 86400;
                                    if($days_left < 0): ?>
                                        <span class="badge bg-danger">Expired</span>
                                    <?php elseif($days_left < 30): ?>
                                        <span class="badge bg-warning">Expiring Soon (<?= round($days_left) ?> days left)</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Valid</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not provided</span>
                                <?php endif; ?>
                             </span>
                         </span>
                        <tr><th>Driver Status</th><td><span class="badge bg-<?= $driverDetails['driver_status'] == 'available' ? 'success' : 'warning' ?>"><?= ucfirst($driverDetails['driver_status'] ?? 'Unknown') ?></span></span> </span>
                        <tr><th>Working Hours (This Week)</th><td><?= $driverDetails['working_hours'] ?? 0 ?> hours</span> </span>
                        <tr><th>Address</th><td><?= nl2br(htmlspecialchars($driverDetails['address'] ?? '')) ?> </span> </span>
                    </span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <?php if($user['role_name'] == 'driver' && $schedules): ?>
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-calendar"></i> Upcoming Schedules</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Departure</th><th>Arrival</th><th>Route</th><th>Bus</th><th>From → To</th> </span>
                    </thead>
                    <tbody>
                        <?php foreach($schedules as $sch): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($sch['schedule_date'])) ?> </span>
                            <td><?= date('h:i A', strtotime($sch['departure_time'])) ?> </span>
                            <td><?= date('h:i A', strtotime($sch['arrival_time'])) ?> </span>
                            <td><?= htmlspecialchars($sch['route_name']) ?> </span>
                            <td><?= $sch['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($sch['start_point']) ?> → <?= htmlspecialchars($sch['end_point']) ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if($user['role_name'] == 'driver' && $trips): ?>
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Trip History</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Date</th><th>Route</th><th>Bus</th><th>Status</th><th>Delay Reason</th> </span>
                    </thead>
                    <tbody>
                        <?php foreach($trips as $trip): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($trip['schedule_date'])) ?> </span>
                            <td><?= htmlspecialchars($trip['route_name']) ?> </span>
                            <td><?= $trip['registration_number'] ?> </span>
                            <td>
                                <span class="badge bg-<?= $trip['trip_status'] == 'completed' ? 'success' : ($trip['trip_status'] == 'delayed' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst($trip['trip_status']) ?>
                                </span>
                             </span>
                            <td><?= $trip['delay_reason'] ?: '-' ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>