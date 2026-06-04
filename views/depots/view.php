<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-building"></i> Depot Details: <?= htmlspecialchars($depot['depot_name']) ?></h2>
        <div>
            <a href="index.php?controller=depot&action=edit&id=<?= $depot['depot_id'] ?>" class="btn btn-warning">Edit</a>
            <a href="index.php?controller=depot&action=index" class="btn btn-secondary">Back</a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Basic Information</div>
                <div class="card-body">
                    <table class="table">
                        <tr><th style="width:40%">Depot ID:</th><td><?= $depot['depot_id'] ?></span></tr>
                        <tr><th>Depot Name:</th><td><?= htmlspecialchars($depot['depot_name']) ?></span></tr>
                        <tr><th>Location:</th><td><?= htmlspecialchars($depot['location']) ?></span></tr>
                        <tr><th>Contact Number:</th><td><?= htmlspecialchars($depot['contact_number']) ?></span></tr>
                        <tr><th>Manager Name:</th><td><?= htmlspecialchars($depot['manager_name']) ?></span></tr>
                        <tr><th>Parking Capacity:</th><td><?= number_format($depot['parking_capacity']) ?> vehicles</span></tr>
                        <tr><th>Operating Hours:</th><td><?= substr($depot['operating_hours_start'] ?? '00:00', 0, 5) ?> - <?= substr($depot['operating_hours_end'] ?? '00:00', 0, 5) ?></span></tr>
                        <tr><th>Status:</th><td><span class="badge bg-<?= $depot['status'] == 'active' ? 'success' : 'danger' ?>"><?= ucfirst($depot['status']) ?></span></span></tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">Statistics</div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <h3><?= number_format($statistics['total_buses'] ?? 0) ?></h3>
                            <p class="text-muted">Buses</p>
                        </div>
                        <div class="col-4">
                            <h3><?= number_format($statistics['total_drivers'] ?? 0) ?></h3>
                            <p class="text-muted">Drivers</p>
                        </div>
                        <div class="col-4">
                            <h3><?= number_format($statistics['active_routes'] ?? 0) ?></h3>
                            <p class="text-muted">Active Routes</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Resources Section -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <i class="bi bi-diagram-3"></i> Depot Resources
        </div>
        <div class="card-body">
            <ul class="nav nav-tabs" id="resourceTabs">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#buses">Buses (<?= count($resources['buses'] ?? []) ?>)</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#drivers">Drivers (<?= count($resources['drivers'] ?? []) ?>)</a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#routes">Routes (<?= count($resources['routes'] ?? []) ?>)</a></li>
            </ul>
            <div class="tab-content mt-3">
                <div class="tab-pane fade show active" id="buses">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Reg Number</th><th>Capacity</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach($resources['buses'] ?? [] as $bus): ?>
                                <tr><td><?= $bus['registration_number'] ?></td><td><?= $bus['seating_capacity'] ?></td><td><?= $bus['bus_status_id'] == 1 ? 'Available' : 'Other' ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="drivers">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Name</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach($resources['drivers'] ?? [] as $driver): ?>
                                <tr><td><?= htmlspecialchars($driver['driver_name']) ?></td><td><?= $driver['status_name'] ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="routes">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Route Name</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach($resources['routes'] ?? [] as $route): ?>
                                <tr><td><?= htmlspecialchars($route['route_name']) ?></td><td><?= $route['is_active'] ? 'Active' : 'Inactive' ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>