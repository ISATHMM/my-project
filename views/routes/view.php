<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-map"></i> <?= htmlspecialchars($route['route_name']) ?></h2>
        <div>
            <a href="index.php?controller=route&action=map&id=<?= $route['route_id'] ?>" class="btn btn-success"><i class="bi bi-map"></i> View on Map</a>
            <a href="index.php?controller=route&action=edit&id=<?= $route['route_id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit</a>
            <a href="index.php?controller=route&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Route Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-geo-alt"></i> Start Point:</strong></p>
                            <p class="text-muted"><?= htmlspecialchars($route['start_point']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-geo-alt-fill"></i> End Point:</strong></p>
                            <p class="text-muted"><?= htmlspecialchars($route['end_point']) ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-arrow-left-right"></i> Distance:</strong></p>
                            <p class="text-muted"><?= $route['total_distance'] ?> km</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-clock"></i> Estimated Duration:</strong></p>
                            <p class="text-muted"><?= $route['estimated_duration'] ?? 'N/A' ?> hours</p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-layers"></i> Service Type:</strong></p>
                            <p class="text-muted"><?= htmlspecialchars($route['service_name'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-building"></i> Depot:</strong></p>
                            <p class="text-muted"><?= htmlspecialchars($route['depot_name'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-flag"></i> Priority:</strong></p>
                            <span class="badge bg-<?= ($route['priority'] ?? 'Medium') == 'High' ? 'danger' : (($route['priority'] ?? 'Medium') == 'Low' ? 'info' : 'warning') ?>">
                                <?= htmlspecialchars($route['priority'] ?? 'Medium') ?>
                            </span>
                        </div>
                        <div class="col-md-6">
                            <p><strong><i class="bi bi-power"></i> Status:</strong></p>
                            <span class="badge bg-<?= $route['is_active'] ? 'success' : 'danger' ?>"><?= $route['is_active'] ? 'Active' : 'Inactive' ?></span>
                        </div>
                    </div>
                    
                    <?php if (!empty($route['intermediate_stops'])): ?>
                    <div class="row">
                        <div class="col-md-12">
                            <p><strong><i class="bi bi-shop"></i> Intermediate Stops:</strong></p>
                            <p class="text-muted"><?= htmlspecialchars($route['intermediate_stops']) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-graph-up"></i> Statistics</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($statistics) && is_array($statistics) && count($statistics) > 0): ?>
                        <p><strong>Total Schedules:</strong> <span class="badge bg-primary"><?= $statistics['total_schedules'] ?? 0 ?></span></p>
                        <p><strong>Completed:</strong> <span class="badge bg-success"><?= $statistics['completed_trips'] ?? 0 ?></span></p>
                        <p><strong>Completion Rate:</strong> <span class="badge bg-info"><?= $statistics['completion_rate'] ?? 0 ?>%</span></p>
                        <p><strong>Avg Delay:</strong> <span class="badge bg-warning"><?= $statistics['avg_delay_minutes'] ?? 0 ?> min</span></p>
                    <?php else: ?>
                        <p class="text-muted text-center"><i class="bi bi-inbox"></i> No statistics available</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($overlappingRoutes) && is_array($overlappingRoutes) && count($overlappingRoutes) > 0): ?>
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Overlapping Routes</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group">
                        <?php foreach ($overlappingRoutes as $oroute): ?>
                            <li class="list-group-item"><?= htmlspecialchars($oroute['route_name']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
