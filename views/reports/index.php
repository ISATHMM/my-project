<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-graph-up"></i> Reports Dashboard</h2>
        <span class="badge bg-info">Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
    </div>
    
    <p class="text-muted">View, analyze, and export comprehensive reports for fuel consumption, maintenance, trip completion, and more.</p>
    
    <!-- Summary Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body text-center">
                    <i class="bi bi-fuel-pump" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Fuel (30 days)</h5>
                    <h3><?= number_format($fuelStats['total_liters'] ?? 0, 0) ?> L</h3>
                    <small>Rs <?= number_format($fuelStats['total_cost'] ?? 0, 2) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <i class="bi bi-tools" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Maintenance (30 days)</h5>
                    <h3><?= number_format($maintenanceStats['total_cost'] ?? 0, 2) ?></h3>
                    <small><?= $maintenanceStats['total_maintenance'] ?? 0 ?> services</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Routine Maintenance</h5>
                    <h3><?= $maintenanceStats['routine_count'] ?? 0 ?></h3>
                    <small>Corrective: <?= $maintenanceStats['corrective_count'] ?? 0 ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body text-center">
                    <i class="bi bi-calculator" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">Avg Cost/Liter</h5>
                    <h3>Rs <?= number_format($fuelStats['avg_cost_per_liter'] ?? 0, 2) ?></h3>
                    <small>Based on <?= $fuelStats['total_refuels'] ?? 0 ?> refuels</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Report Links Grid -->
    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-fuel-pump"></i> Fuel Reports</h5>
                </div>
                <div class="card-body">
                    <p>Analyze fuel consumption patterns, track costs, and identify fuel-efficient vehicles.</p>
                    <ul class="text-muted">
                        <li>Total fuel consumption by period</li>
                        <li>Cost analysis and trends</li>
                        <li>Fuel efficiency by vehicle</li>
                    </ul>
                    <a href="index.php?controller=report&action=fuelReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Fuel Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-tools"></i> Maintenance Reports</h5>
                </div>
                <div class="card-body">
                    <p>Track maintenance costs, schedule compliance, and repair patterns.</p>
                    <ul class="text-muted">
                        <li>Routine vs corrective maintenance</li>
                        <li>Cost breakdown by vehicle</li>
                        <li>Upcoming maintenance alerts</li>
                    </ul>
                    <a href="index.php?controller=report&action=maintenanceReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Maintenance Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-check2-circle"></i> Trip Completion Report</h5>
                </div>
                <div class="card-body">
                    <p>Monitor trip success rates, delays, and cancellation patterns.</p>
                    <ul class="text-muted">
                        <li>Completion rate by route/depot</li>
                        <li>Delayed trips analysis</li>
                        <li>On-time performance</li>
                    </ul>
                    <a href="index.php?controller=report&action=tripCompletionReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Trip Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-map"></i> Route Performance</h5>
                </div>
                <div class="card-body">
                    <p>Analyze route efficiency and performance metrics.</p>
                    <ul class="text-muted">
                        <li>Route-wise completion rates</li>
                        <li>Average delays by route</li>
                        <li>Resource allocation analysis</li>
                    </ul>
                    <a href="index.php?controller=report&action=routePerformanceReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Route Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-leaf"></i> Eco-Efficiency Report</h5>
                </div>
                <div class="card-body">
                    <p>Environmental impact analysis and sustainability metrics.</p>
                    <ul class="text-muted">
                        <li>Carbon footprint calculation</li>
                        <li>Fuel efficiency rating</li>
                        <li>Cost-saving recommendations</li>
                    </ul>
                    <a href="index.php?controller=report&action=ecoReport" class="btn btn-success w-100">
                        <i class="bi bi-eye"></i> View Eco Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-car-front"></i> Vehicle Utilization</h5>
                </div>
                <div class="card-body">
                    <p>Track vehicle usage and identify underutilized assets.</p>
                    <ul class="text-muted">
                        <li>Utilization rates by vehicle</li>
                        <li>Idle vehicle identification</li>
                        <li>Optimization recommendations</li>
                    </ul>
                    <a href="index.php?controller=report&action=utilizationReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Utilization Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-people"></i> Driver Performance</h5>
                </div>
                <div class="card-body">
                    <p>Evaluate driver performance and efficiency metrics.</p>
                    <ul class="text-muted">
                        <li>Completion rates by driver</li>
                        <li>On-time performance</li>
                        <li>Fuel efficiency by driver</li>
                    </ul>
                    <a href="index.php?controller=report&action=driverPerformanceReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Driver Report
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-cash-stack"></i> Financial Summary</h5>
                </div>
                <div class="card-body">
                    <p>Consolidated financial overview of operations.</p>
                    <ul class="text-muted">
                        <li>Fuel vs maintenance costs</li>
                        <li>Monthly cost trends</li>
                        <li>Cost per kilometer analysis</li>
                    </ul>
                    <a href="index.php?controller=report&action=financialReport" class="btn btn-primary w-100">
                        <i class="bi bi-eye"></i> View Financial Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>