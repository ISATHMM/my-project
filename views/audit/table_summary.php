<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-table"></i> Table Activity Summary</h2>
        <a href="index.php?controller=audit&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Audit Logs
        </a>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filter</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="controller" value="audit">
                <input type="hidden" name="action" value="tableSummary">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $_GET['start_date'] ?? '' ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $_GET['end_date'] ?? '' ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Table Activity -->
    <div class="card mb-4">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-table"></i> Activity by Table</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Table Name</th>
                            <th class="text-end">Total Actions</th>
                            <th class="text-end">Creates</th>
                            <th class="text-end">Updates</th>
                            <th class="text-end">Deletes</th>
                        </span>
                    </thead>
                    <tbody>
                        <?php if(empty($tableSummary)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4">No activity found</span>
                             </span>
                        <?php else: ?>
                            <?php foreach($tableSummary as $table): ?>
                            <tr>
                                <td><?= ucfirst(str_replace('_', ' ', $table['table_name'])) ?> </span>
                                <td class="text-end"><?= number_format($table['total_actions']) ?> </span>
                                <td class="text-end"><?= number_format($table['creates']) ?> </span>
                                <td class="text-end"><?= number_format($table['updates']) ?> </span>
                                <td class="text-end"><?= number_format($table['deletes']) ?> </span>
                             </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Daily Activity Trend -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-graph-up"></i> Daily Activity Trend (Last 30 Days)</h5>
        </div>
        <div class="card-body">
            <canvas id="dailyActivityChart" height="100"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Activity Chart
var dailyCtx = document.getElementById('dailyActivityChart').getContext('2d');
var dailyData = <?= json_encode($dailyActivity ?? []) ?>;
new Chart(dailyCtx, {
    type: 'line',
    data: {
        labels: dailyData.map(d => d.date),
        datasets: [
            {
                label: 'Total Actions',
                data: dailyData.map(d => d.total_actions),
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                fill: true
            },
            {
                label: 'Logins',
                data: dailyData.map(d => d.logins),
                borderColor: '#28a745',
                fill: false
            },
            {
                label: 'Creates',
                data: dailyData.map(d => d.creates),
                borderColor: '#ffc107',
                fill: false
            },
            {
                label: 'Deletes',
                data: dailyData.map(d => d.deletes),
                borderColor: '#dc3545',
                fill: false
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: 'Number of Actions' }
            }
        }
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>