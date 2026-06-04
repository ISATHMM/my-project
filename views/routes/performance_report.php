<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-graph-up"></i> Route Performance Report</h2>
        <a href="index.php?controller=route&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>
    
    <!-- Filter Card -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="index.php?controller=route&action=performanceReport">
                <div class="row">
                    <div class="col-md-4">
                        <label for="depot" class="form-label"><i class="bi bi-building"></i> Filter by Depot:</label>
                        <select class="form-select" id="depot" name="depot">
                            <option value="">All Depots</option>
                            <?php 
                            $db = \Config\Database::getInstance();
                            $depots = $db->select('depots', '*', "status = 'active'");
                            foreach ($depots as $depot):
                            ?>
                                <option value="<?= $depot['depot_id'] ?>" <?= ($_GET['depot'] ?? '') == $depot['depot_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($depot['depot_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="bi bi-arrow-repeat"></i> Generate Report
                        </button>
                        <a href="index.php?controller=route&action=performanceReport" class="btn btn-secondary">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Report Data -->
    <?php if (!empty($report)): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th><i class="bi bi-map"></i> Route Name</th>
                        <th><i class="bi bi-ticket"></i> Total Trips</th>
                        <th><i class="bi bi-check-circle"></i> Completed</th>
                        <th><i class="bi bi-percent"></i> Completion Rate</th>
                        <th><i class="bi bi-arrow-left-right"></i> Avg Distance</th>
                        <th><i class="bi bi-clock"></i> Avg Duration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['route_name']) ?></td>
                            <td><span class="badge bg-primary"><?= $row['total_trips'] ?></span></td>
                            <td><span class="badge bg-success"><?= $row['completed_trips'] ?></span></td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?= $row['completion_rate'] ?>%" aria-valuenow="<?= $row['completion_rate'] ?>" aria-valuemin="0" aria-valuemax="100">
                                        <?= $row['completion_rate'] ?>%
                                    </div>
                                </div>
                            </td>
                            <td><?= $row['avg_distance'] ?? 0 ?> km</td>
                            <td><?= $row['avg_duration'] ?? 0 ?> hrs</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                <p class="mt-3">No performance data available</p>
                <small>Select a depot and click "Generate Report" to view route performance data.</small>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
