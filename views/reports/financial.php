<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-cash-stack"></i> Financial Summary Report</h2>
        <a href="index.php?controller=report&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Reports
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5><i class="bi bi-funnel"></i> Filter Reports</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="report">
                <input type="hidden" name="action" value="financialReport">
                <div class="col-md-3">
                    <label class="form-label">Date From</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $_GET['start_date'] ?? date('Y-m-01') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date To</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $_GET['end_date'] ?? date('Y-m-t') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Depot</label>
                    <select name="depot_id" class="form-select">
                        <option value="">All Depots</option>
                        <?php foreach($depots as $depot): ?>
                            <option value="<?= $depot['depot_id'] ?>" <?= ($_GET['depot_id'] ?? '') == $depot['depot_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($depot['depot_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">Apply Filters</button>
                    <a href="index.php?controller=report&action=financialReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Total Cost Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3>Total Operating Cost</h3>
                    <h1 class="display-2">Rs <?= number_format($totalCost, 2) ?></h1>
                    <p><?= date('F d, Y', strtotime($startDate)) ?> - <?= date('F d, Y', strtotime($endDate)) ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cost Breakdown -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-fuel-pump"></i> Fuel Costs</h5>
                </div>
                <div class="card-body text-center">
                    <h2>Rs <?= number_format($totalFuelCost, 2) ?></h2>
                    <p><?= number_format($totalFuelCost / max($totalCost, 1) * 100, 1) ?>% of total</p>
                    <hr>
                    <div class="row">
                        <div class="col-6">
                            <small>Total Liters</small>
                            <h4><?= number_format($fuelSummary['total_liters'] ?? 0, 0) ?> L</h4>
                        </div>
                        <div class="col-6">
                            <small>Avg Cost/Liter</small>
                            <h4>Rs <?= number_format($fuelSummary['avg_cost_per_liter'] ?? 0, 2) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-warning text-dark">
                    <h5><i class="bi bi-tools"></i> Maintenance Costs</h5>
                </div>
                <div class="card-body text-center">
                    <h2>Rs <?= number_format($totalMaintenanceCost, 2) ?></h2>
                    <p><?= number_format($totalMaintenanceCost / max($totalCost, 1) * 100, 1) ?>% of total</p>
                    <hr>
                    <div class="row">
                        <div class="col-6">
                            <small>Routine Maintenance</small>
                            <h4><?= number_format($maintenanceSummary['routine_count'] ?? 0) ?></h4>
                        </div>
                        <div class="col-6">
                            <small>Corrective Maintenance</small>
                            <h4><?= number_format($maintenanceSummary['corrective_count'] ?? 0) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cost Breakdown Chart -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-pie-chart"></i> Cost Breakdown</h5>
        </div>
        <div class="card-body">
            <canvas id="costBreakdownChart" height="150"></canvas>
        </div>
    </div>
    
    <!-- Monthly Trends -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-calendar-month"></i> Monthly Cost Trends</h5>
        </div>
        <div class="card-body">
            <canvas id="monthlyTrendsChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Cost Per Kilometer (Estimated) -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            <h5><i class="bi bi-speedometer2"></i> Estimated Cost per Kilometer</h5>
        </div>
        <div class="card-body text-center">
            <h1 class="display-3">Rs <?= number_format($costPerKm, 2) ?></h1>
            <p class="text-muted">Based on total cost divided by total distance traveled (estimated from fuel logs)</p>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end">
        <a href="index.php?controller=report&action=export&type=financial&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Cost Breakdown Pie Chart
var breakdownCtx = document.getElementById('costBreakdownChart').getContext('2d');
new Chart(breakdownCtx, {
    type: 'pie',
    data: {
        labels: ['Fuel Cost', 'Maintenance Cost'],
        datasets: [{
            data: [<?= $totalFuelCost ?>, <?= $totalMaintenanceCost ?>],
            backgroundColor: ['#28a745', '#ffc107']
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Monthly Trends Chart
var monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
var monthlyData = <?= json_encode($monthlyTrends) ?>;
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(m => m.month),
        datasets: [
            { label: 'Fuel Cost (Rs)', data: monthlyData.map(m => m.fuel_cost), borderColor: '#28a745', fill: false },
            { label: 'Maintenance Cost (Rs)', data: monthlyData.map(m => m.maintenance_cost), borderColor: '#ffc107', fill: false },
            { label: 'Total Cost (Rs)', data: monthlyData.map(m => m.fuel_cost + m.maintenance_cost), borderColor: '#007bff', fill: false, borderWidth: 2 }
        ]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { title: { display: true, text: 'Cost (Rs)' } } }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>