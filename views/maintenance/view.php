<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-tools"></i> Maintenance Record Details</h2>
        <div>
            <a href="index.php?controller=maintenance&action=edit&id=<?= $maintenance['maintenance_id'] ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="index.php?controller=maintenance&action=delete&id=<?= $maintenance['maintenance_id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this record?')">
                <i class="bi bi-trash"></i> Delete
            </a>
            <a href="index.php?controller=maintenance&action=index" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
    
    <div class="row">
        <!-- Maintenance Record Information -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Maintenance Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><th style="width:40%">Record ID</th><td><?= $maintenance['maintenance_id'] ?> </span> </span>
                            <tr><th>Maintenance Date</th><td><?= date('d/m/Y', strtotime($maintenance['maintenance_date'])) ?> </span> </span>
                            <tr><th>Maintenance Type</th><td><?= ucfirst(str_replace('_', ' ', $maintenance['maintenance_type'])) ?> </span> </span>
                            <tr><th>Cost</th><td>Rs <?= number_format($maintenance['cost'], 2) ?> </span> </span>
                            <tr><th>Next Maintenance Due</th>
                                <td>
                                    <?php if($maintenance['next_maintenance_due']): ?>
                                        <?php
                                        $daysLeft = (strtotime($maintenance['next_maintenance_due']) - time()) / 86400;
                                        $badgeClass = $daysLeft < 0 ? 'danger' : ($daysLeft < 7 ? 'warning' : 'secondary');
                                        ?>
                                        <span class="badge bg-<?= $badgeClass ?>"><?= date('d/m/Y', strtotime($maintenance['next_maintenance_due'])) ?></span>
                                        <?php if($daysLeft < 0): ?>
                                            <span class="text-danger ms-2">(Overdue by <?= abs(round($daysLeft)) ?> days)</span>
                                        <?php elseif($daysLeft < 7): ?>
                                            <span class="text-warning ms-2">(Due in <?= round($daysLeft) ?> days)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                 </span>
                             </span>
                            <tr><th>Recorded By</th><td><?= htmlspecialchars($maintenance['recorded_by_name'] ?? 'N/A') ?> </span> </span>
                            <tr><th>Description</th><td><?= nl2br(htmlspecialchars($maintenance['description'] ?? '')) ?> </span> </span>
                        </tbody>
                    </span>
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
                            <tr><th style="width:40%">Bus ID</th><td><?= $maintenance['bus_id'] ?> </span> </span>
                            <tr><th>Registration Number</th><td><?= $maintenance['registration_number'] ?> </span> </span>
                            <tr><th>Bus Type</th><td><?= ucfirst($maintenance['bus_type']) ?> </span> </span>
                            <tr><th>Depot</th><td><?= htmlspecialchars($maintenance['depot_name'] ?? 'N/A') ?> </span> </span>
                            <tr><th>Current Status</th>
                                <td>
                                    <?php
                                    $statusClass = $maintenance['bus_status'] ?? 'available';
                                    $badgeColor = $statusClass == 'available' ? 'success' : ($statusClass == 'maintenance' ? 'danger' : 'warning');
                                    ?>
                                    <span class="badge bg-<?= $badgeColor ?>"><?= ucfirst($statusClass) ?></span>
                                 </span>
                             </span>
                        </tbody>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>