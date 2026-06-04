<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-fuel-pump"></i> Fuel Consumption Report</h2>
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
                <input type="hidden" name="action" value="fuelReport">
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
                    <a href="index.php?controller=report&action=fuelReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6>Total Fuel</h6>
                    <h3><?= number_format($report['summary']['total_liters'] ?? 0, 2) ?> L</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6>Total Cost</h6>
                    <h3>Rs <?= number_format($report['summary']['total_cost'] ?? 0, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6>Avg Cost/Liter</h6>
                    <h3>Rs <?= number_format($report['summary']['avg_cost_per_liter'] ?? 0, 2) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body text-center">
                    <h6>Total Refuels</h6>
                    <h3><?= number_format($report['summary']['total_refuels'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Efficiency Chart Placeholder -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-graph-up"></i> Fuel Efficiency by Bus (km/L)</h5>
        </div>
        <div class="card-body">
            <canvas id="efficiencyChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Monthly Trends -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-calendar-month"></i> Monthly Fuel Trends</h5>
        </div>
        <div class="card-body">
            <canvas id="monthlyTrends" height="80"></canvas>
        </div>
    </div>
    
    <!-- By Depot -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-building"></i> Fuel Consumption by Depot</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Depot</th><th>Refuels</th><th class="text-end">Total Liters</th><th class="text-end">Total Cost</th><th class="text-end">Avg Cost/Liter</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['by_depot'] as $depot): ?>
                        <tr>
                            <td><?= htmlspecialchars($depot['depot_name']) ?> </span>
                            <td><?= $depot['refuel_count'] ?> </span>
                            <td class="text-end"><?= number_format($depot['total_liters'], 2) ?> </span>
                            <td class="text-end">Rs <?= number_format($depot['total_cost'], 2) ?> </span>
                            <td class="text-end">Rs <?= number_format($depot['avg_cost_per_liter'], 2) ?> </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end">
        <a href="index.php?controller=report&action=export&type=fuel&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Fuel Efficiency Chart
var efficiencyCtx = document.getElementById('efficiencyChart').getContext('2d');
var efficiencyData = <?= json_encode(array_slice($report['efficiency_ranking'] ?? [], 0, 10)) ?>;
new Chart(efficiencyCtx, {
    type: 'bar',
    data: {
        labels: efficiencyData.map(b => b.registration_number),
        datasets: [{
            label: 'Fuel Efficiency (km/L)',
            data: efficiencyData.map(b => b.fuel_efficiency || 0),
            backgroundColor: efficiencyData.map(b => (b.fuel_efficiency || 0) >= 5 ? 'green' : ((b.fuel_efficiency || 0) >= 3 ? 'orange' : 'red')),
            borderRadius: 5
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Monthly Trends Chart
var monthlyCtx = document.getElementById('monthlyTrends').getContext('2d');
var monthlyData = <?= json_encode($report['monthly_trends'] ?? []) ?>;
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(m => m.month_name),
        datasets: [
            { label: 'Total Liters', data: monthlyData.map(m => m.total_liters), borderColor: 'blue', fill: false },
            { label: 'Total Cost (Rs)', data: monthlyData.map(m => m.total_cost), borderColor: 'red', fill: false }
        ]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>