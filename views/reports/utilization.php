<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-car-front"></i> Vehicle Utilization Report</h2>
        <a href="index.php?controller=report&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Reports
        </a>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6>Total Buses</h6>
                    <h3><?= number_format($report['summary']['total_buses'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Avg Utilization</h6>
                    <h3><?= number_format($report['summary']['avg_utilization'] ?? 0, 1) ?>%</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h6>Underutilized</h6>
                    <h3><?= number_format($report['summary']['low_utilization_count'] ?? 0) ?></h3>
                    <small>&lt; 50%</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h6>Overutilized</h6>
                    <h3><?= number_format($report['summary']['high_utilization_count'] ?? 0) ?></h3>
                    <small>&gt; 80%</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Utilization Chart -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-bar-chart"></i> Vehicle Utilization Rates</h5>
        </div>
        <div class="card-body">
            <canvas id="utilizationChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Underutilized Vehicles -->
    <?php if(!empty($report['underutilized_vehicles'])): ?>
    <div class="card mb-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5><i class="bi bi-arrow-down-circle"></i> Underutilized Vehicles (&lt; 50% Utilization)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Type</th><th>Depot</th><th>Schedules (30 days)</th><th>Utilization Rate</th><th>Recommendation</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['underutilized_vehicles'] as $bus): ?>
                        <tr>
                            <td><?= $bus['registration_number'] ?> </span>
                            <td><?= $bus['bus_type'] ?> </span>
                            <td><?= htmlspecialchars($bus['depot']) ?> </span>
                            <td><?= $bus['schedules_30_days'] ?> trips</span>
                            <td><span class="badge bg-warning"><?= number_format($bus['utilization_rate'], 1) ?>%</span></span>
                            <td>Consider reallocating to busier routes or sharing with other depots</span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Overutilized Vehicles -->
    <?php if(!empty($report['overutilized_vehicles'])): ?>
    <div class="card mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h5><i class="bi bi-arrow-up-circle"></i> Overutilized Vehicles (&gt; 85% Utilization)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Type</th><th>Depot</th><th>Schedules (30 days)</th><th>Utilization Rate</th><th>Recommendation</th><tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['overutilized_vehicles'] as $bus): ?>
                        <tr>
                            <td><?= $bus['registration_number'] ?> </span>
                            <td><?= $bus['bus_type'] ?> </span>
                            <td><?= htmlspecialchars($bus['depot']) ?> </span>
                            <td><?= $bus['schedules_30_days'] ?> trips</span>
                            <td><span class="badge bg-danger"><?= number_format($bus['utilization_rate'], 1) ?>%</span></span>
                            <td>Consider adding more buses to this route or redistributing load</span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Idle Vehicles -->
    <?php if(!empty($report['idle_vehicles'])): ?>
    <div class="card mb-4 border-info">
        <div class="card-header bg-info text-white">
            <h5><i class="bi bi-hourglass-split"></i> Idle Vehicles (No schedules in 7+ days)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Type</th><th>Depot</th><th>Last Schedule Date</th><th>Days Idle</th><th>Recommendation</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['idle_vehicles'] as $bus): ?>
                        <tr>
                            <td><?= $bus['registration_number'] ?> </span>
                            <td><?= $bus['type_name'] ?> </span>
                            <td><?= htmlspecialchars($bus['depot_name']) ?> </span>
                            <td><?= $bus['last_schedule_date'] ?? 'Never' ?> </span>
                            <td><span class="badge bg-info"><?= $bus['days_idle'] ?? 'N/A' ?> days</span></span>
                            <td>Schedule for maintenance or assign to routes</span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- All Vehicles Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-table"></i> All Vehicles Utilization Details</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Type</th><th>Depot</th><th>Status</th><th>Schedules (30d)</th><th>Utilization</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['utilization_data'] as $bus): ?>
                        <tr>
                            <td><?= $bus['registration_number'] ?> </span>
                            <td><?= $bus['bus_type'] ?> </span>
                            <td><?= htmlspecialchars($bus['depot']) ?> </span>
                            <td><span class="badge bg-secondary"><?= $bus['status'] ?></span></span>
                            <td><?= $bus['schedules_30_days'] ?> trips</span>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-<?= $bus['utilization_rate'] >= 80 ? 'danger' : ($bus['utilization_rate'] >= 50 ? 'success' : 'warning') ?>" 
                                         style="width: <?= $bus['utilization_rate'] ?>%">
                                        <?= number_format($bus['utilization_rate'], 1) ?>%
                                    </div>
                                </div>
                             </span>
                            <td>
                                <span class="badge bg-<?= $bus['status'] == 'High' ? 'danger' : ($bus['status'] == 'Medium' ? 'success' : 'warning') ?>">
                                    <?= $bus['status'] ?>
                                </span>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end mt-4">
        <a href="index.php?controller=report&action=export&type=utilization&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Utilization Chart
var utilCtx = document.getElementById('utilizationChart').getContext('2d');
var utilData = <?= json_encode($report['utilization_data'] ?? []) ?>;
new Chart(utilCtx, {
    type: 'bar',
    data: {
        labels: utilData.map(b => b.registration_number),
        datasets: [{
            label: 'Utilization Rate (%)',
            data: utilData.map(b => b.utilization_rate),
            backgroundColor: utilData.map(b => b.utilization_rate >= 80 ? '#dc3545' : (b.utilization_rate >= 50 ? '#28a745' : '#ffc107')),
            borderRadius: 5
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { max: 100, title: { display: true, text: 'Utilization Rate (%)' } } }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>