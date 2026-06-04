<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-leaf"></i> Eco-Efficiency & Sustainability Report</h2>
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
                <input type="hidden" name="action" value="ecoReport">
                <div class="col-md-4">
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
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">Apply Filters</button>
                    <a href="index.php?controller=report&action=ecoReport" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Overall Score Card -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card bg-<?= $report['rating_color'] ?? 'info' ?> text-white">
                <div class="card-body text-center">
                    <i class="bi bi-star-fill" style="font-size: 3rem;"></i>
                    <h2 class="mt-2">Fleet Fuel Efficiency Score</h2>
                    <h1 class="display-1"><?= number_format($report['average_fleet_efficiency'] ?? 0, 2) ?> km/L</h1>
                    <h4><?= $report['efficiency_rating'] ?? 'Average' ?></h4>
                    <p><?= $report['rating_message'] ?? '' ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Carbon Footprint -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <i class="bi bi-cloud" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Estimated CO₂ Emissions</h5>
                    <h2><?= number_format($report['carbon_footprint']['estimated_co2_kg'] ?? 0, 0) ?> kg</h2>
                    <small>Based on <?= number_format($report['carbon_footprint']['total_liters'] ?? 0, 0) ?> liters of fuel</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body text-center">
                    <i class="bi bi-cash-stack" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Estimated Fuel Cost</h5>
                    <h2>Rs <?= number_format($report['carbon_footprint']['estimated_cost'] ?? 0, 2) ?></h2>
                    <small>Last 30 days</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Efficiency Ranking -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-speedometer2"></i> Fuel Efficiency by Bus (km/L)</h5>
        </div>
        <div class="card-body">
            <canvas id="efficiencyChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Inefficient Buses Alert -->
    <?php if(!empty($report['inefficient_buses'])): ?>
    <div class="card mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h5><i class="bi bi-exclamation-triangle"></i> High Fuel Consumption Buses (Below 4 km/L)</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr><th>Bus</th><th>Depot</th><th>Refuels</th><th>Avg Fuel/Refuel</th><th>Efficiency</th><th>Recommendation</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($report['inefficient_buses'] as $bus): ?>
                        <tr>
                            <td><?= $bus['registration_number'] ?> </span>
                            <td><?= htmlspecialchars($bus['depot_name']) ?> </span>
                            <td><?= $bus['refuel_count'] ?> </span>
                            <td><?= number_format($bus['avg_liters_per_refuel'], 2) ?> L</span>
                            <td><span class="badge bg-danger"><?= number_format($bus['fuel_efficiency'], 2) ?> km/L</span></span>
                            <td>
                                <ul class="mb-0 small">
                                    <li>Schedule maintenance check</li>
                                    <li>Check tire pressure</li>
                                    <li>Review driver behavior</li>
                                </ul>
                             </span>
                         </span>
                        <?php endforeach; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Monthly Trends -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5><i class="bi bi-calendar-month"></i> Monthly Fuel Efficiency Trends</h5>
        </div>
        <div class="card-body">
            <canvas id="monthlyTrends" height="80"></canvas>
        </div>
    </div>
    
    <!-- Recommendations -->
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5><i class="bi bi-lightbulb"></i> Cost-Saving Recommendations</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach($report['recommendations'] as $rec): ?>
                <div class="col-md-6 mb-3">
                    <div class="alert alert-<?= $rec['priority'] == 'High' ? 'danger' : ($rec['priority'] == 'Medium' ? 'warning' : 'info') ?>">
                        <strong><?= $rec['title'] ?></strong>
                        <p class="mb-0 small"><?= $rec['message'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Export Button -->
    <div class="text-end">
        <a href="index.php?controller=report&action=export&type=eco&<?= http_build_query($_GET) ?>" class="btn btn-success">
            <i class="bi bi-download"></i> Export to CSV
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Efficiency Chart
var efficiencyCtx = document.getElementById('efficiencyChart').getContext('2d');
var efficiencyData = <?= json_encode(array_slice($report['efficiency_ranking'] ?? [], 0, 15)) ?>;
new Chart(efficiencyCtx, {
    type: 'bar',
    data: {
        labels: efficiencyData.map(b => b.registration_number),
        datasets: [{
            label: 'Fuel Efficiency (km/L)',
            data: efficiencyData.map(b => b.fuel_efficiency || 0),
            backgroundColor: efficiencyData.map(b => (b.fuel_efficiency || 0) >= 5 ? '#28a745' : ((b.fuel_efficiency || 0) >= 3 ? '#ffc107' : '#dc3545')),
            borderRadius: 5
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { title: { display: true, text: 'km/L' } } }
    }
});

// Monthly Trends Chart
var monthlyCtx = document.getElementById('monthlyTrends').getContext('2d');
var monthlyData = <?= json_encode($report['monthly_trends'] ?? []) ?>;
new Chart(monthlyCtx, {
    type: 'line',
    data: {
        labels: monthlyData.map(m => m.month_name),
        datasets: [{
            label: 'Average Fuel Efficiency (km/L)',
            data: monthlyData.map(m => m.avg_efficiency || 0),
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            fill: true
        }]
    },
    options: { 
        responsive: true, 
        maintainAspectRatio: true,
        scales: { y: { title: { display: true, text: 'km/L' } } }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>