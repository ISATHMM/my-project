<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-bus-front"></i> Bus Details: <?= htmlspecialchars($bus['registration_number']) ?></h2>
        <div>
            <a href="index.php?controller=bus&action=edit&id=<?= $bus['bus_id'] ?>" class="btn btn-warning">Edit</a>
            <a href="index.php?controller=bus&action=index" class="btn btn-secondary">Back</a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Basic Information</div>
                <div class="card-body">
                    <table class="table">
                        <tr><th style="width:40%">Registration Number:</th><td><?= htmlspecialchars($bus['registration_number']) ?></td></tr>
                        <tr><th>Bus Type:</th><td><?= ucfirst($bus['type_name']) ?></td></tr>
                        <tr><th>Seating Capacity:</th><td><?= $bus['seating_capacity'] ?> seats</td></tr>
                        <tr><th>Fuel Type:</th><td><?= ucfirst($bus['fuel_name']) ?></td></tr>
                        <tr><th>Current Mileage:</th><td><?= number_format($bus['current_mileage']) ?> km</td></tr>
                        <tr><th>Status:</th><td><span class="badge bg-<?= $bus['status_name'] == 'available' ? 'success' : 'warning' ?>"><?= ucfirst($bus['status_name']) ?></span></td></tr>
                        <tr><th>Depot:</th><td><?= htmlspecialchars($bus['depot_name']) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-info text-white">Maintenance History</div>
                <div class="card-body">
                    <?php if (empty($maintenanceHistory)): ?>
                        <p class="text-muted">No maintenance records found.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Date</th><th>Type</th><th>Cost</th></tr></thead>
                                <tbody>
                                    <?php foreach(array_slice($maintenanceHistory, 0, 5) as $m): ?>
                                    <tr>
                                        <td><?= $m['maintenance_date'] ?></td>
                                        <td><?= $m['type_name'] ?></td>
                                        <td>Rs <?= number_format($m['cost']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>