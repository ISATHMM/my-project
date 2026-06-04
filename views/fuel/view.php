<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-fuel-pump"></i> Fuel Record Details</h2>
        <div>
            <a href="index.php?controller=fuel&action=edit&id=<?= $fuel['fuel_log_id'] ?>" class="btn btn-warning btn-sm">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="index.php?controller=fuel&action=delete&id=<?= $fuel['fuel_log_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this record?')">
                <i class="bi bi-trash"></i> Delete
            </a>
            <a href="index.php?controller=fuel&action=index" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
    
    <div class="row">
        <!-- Fuel Record Information -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Fuel Record Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><th style="width: 40%;">Record ID</th><td><?= $fuel['fuel_log_id'] ?></td></tr>
                            <tr><th>Fuel Date</th><td><?= date('d/m/Y', strtotime($fuel['fuel_date'])) ?></td></tr>
                            <tr><th>Fuel Liters</th><td><?= number_format($fuel['fuel_liters'], 2) ?> L</td></tr>
                            <tr><th>Fuel Cost</th><td>Rs <?= number_format($fuel['fuel_cost'], 2) ?></td></tr>
                            <tr><th>Odometer Reading</th><td><?= number_format($fuel['odometer_reading']) ?> km</td></tr>
                            <?php if($efficiency): ?>
                            <tr><th>Fuel Efficiency</th>
                                <td><span class="badge bg-<?= $efficiency >= 5 ? 'success' : ($efficiency >= 3 ? 'warning' : 'danger') ?>"><?= number_format($efficiency, 2) ?> km/L</span></td>
                            </tr>
                            <?php endif; ?>
                            <tr><th>Recorded By</th><td><?= htmlspecialchars($fuel['recorded_by_name'] ?? 'N/A') ?></td></tr>
                            <tr><th>Recorded At</th><td><?= $fuel['created_at'] ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Bus Information -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-bus-front"></i> Bus Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><th style="width: 40%;">Bus ID</th><td><?= $fuel['bus_id'] ?></td></tr>
                            <tr><th>Registration Number</th><td><?= $fuel['registration_number'] ?></td></tr>
                            <tr><th>Bus Type</th><td><?= ucfirst($fuel['bus_type'] ?? 'N/A') ?></td></tr>
                            <tr><th>Seating Capacity</th><td><?= $fuel['seating_capacity'] ?> seats</td></tr>
                            <tr><th>Current Mileage</th><td><?= number_format($fuel['current_mileage']) ?> km</td></tr>
                            <tr><th>Assigned Depot</th><td><?= htmlspecialchars($fuel['depot_name'] ?? 'N/A') ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Fuel History for this Bus -->
    <div class="card mt-3">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Fuel History for <?= $fuel['registration_number'] ?> (Last 10 Records)</h5>
        </div>
        <div class="card-body">
            <?php if($fuelHistory): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm">
                        <thead class="table-dark">
                            <tr><th>Date</th><th>Liters</th><th class="text-end">Cost (Rs)</th><th>Odometer (km)</th> </span>
                        </thead>
                        <tbody>
                            <?php foreach($fuelHistory as $record): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($record['fuel_date'])) ?></span>
                                <td><?= number_format($record['fuel_liters'], 2) ?></span>
                                <td class="text-end"><?= number_format($record['fuel_cost'], 2) ?></span>
                                <td><?= number_format($record['odometer_reading']) ?></span>
                             </span>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No fuel history available for this bus.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>