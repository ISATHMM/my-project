<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-gear"></i> System Settings</h2>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if($success): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="row">
        <!-- General Settings -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-sliders"></i> General Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php?controller=settings&action=update">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Application Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($settings['app_name']) ?>" disabled>
                                <small class="text-muted">Read-only</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Timezone</label>
                                <select name="timezone" class="form-select">
                                    <option value="Asia/Kathmandu" <?= $settings['timezone'] == 'Asia/Kathmandu' ? 'selected' : '' ?>>Asia/Kathmandu (UTC+5:45)</option>
                                    <option value="Asia/Kolkata" <?= $settings['timezone'] == 'Asia/Kolkata' ? 'selected' : '' ?>>Asia/Kolkata (UTC+5:30)</option>
                                    <option value="UTC" <?= $settings['timezone'] == 'UTC' ? 'selected' : '' ?>>UTC</option>
                                    <option value="Asia/Bangkok" <?= $settings['timezone'] == 'Asia/Bangkok' ? 'selected' : '' ?>>Asia/Bangkok (UTC+7)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date Format</label>
                                <select name="date_format" class="form-select">
                                    <option value="Y-m-d" <?= $settings['date_format'] == 'Y-m-d' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                                    <option value="d-m-Y" <?= $settings['date_format'] == 'd-m-Y' ? 'selected' : '' ?>>DD-MM-YYYY</option>
                                    <option value="m/d/Y" <?= $settings['date_format'] == 'm/d/Y' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Time Format</label>
                                <select name="time_format" class="form-select">
                                    <option value="H:i:s" <?= $settings['time_format'] == 'H:i:s' ? 'selected' : '' ?>>24-hour (HH:MM:SS)</option>
                                    <option value="h:i:s A" <?= $settings['time_format'] == 'h:i:s A' ? 'selected' : '' ?>>12-hour (HH:MM:SS AM/PM)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Currency</label>
                                <select name="currency" class="form-select">
                                    <option value="NPR" <?= $settings['currency'] == 'NPR' ? 'selected' : '' ?>>NPR (Nepalese Rupee)</option>
                                    <option value="USD" <?= $settings['currency'] == 'USD' ? 'selected' : '' ?>>USD (US Dollar)</option>
                                    <option value="INR" <?= $settings['currency'] == 'INR' ? 'selected' : '' ?>>INR (Indian Rupee)</option>
                                    <option value="EUR" <?= $settings['currency'] == 'EUR' ? 'selected' : '' ?>>EUR (Euro)</option>
                                </select>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">System Behavior</h6>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" 
                                    <?= $settings['maintenance_mode'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="maintenance_mode">
                                    <strong>Maintenance Mode</strong>
                                    <br><small class="text-muted">When enabled, only administrators can access the system</small>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="debug_mode" id="debug_mode" 
                                    <?= $settings['debug_mode'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="debug_mode">
                                    <strong>Debug Mode</strong>
                                    <br><small class="text-muted">Enable detailed error reporting (not recommended for production)</small>
                                </label>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3">Notifications</h6>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="notification_enabled" id="notification_enabled" 
                                    <?= $settings['notification_enabled'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="notification_enabled">
                                    <strong>Enable Notifications</strong>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" 
                                    <?= $settings['email_notifications'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="email_notifications">
                                    <strong>Email Notifications</strong>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" 
                                    <?= $settings['sms_notifications'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="sms_notifications">
                                    <strong>SMS Notifications</strong>
                                </label>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Save Settings</button>
                            <a href="index.php?controller=dashboard&action=index" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- System Info Sidebar -->
        <div class="col-md-4">
            <!-- System Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> System Information</h5>
                </div>
                <div class="card-body">
                    <div id="systemInfo" style="font-size: 0.9rem;">
                        <p class="text-muted text-center"><i class="bi bi-hourglass-split"></i> Loading...</p>
                    </div>
                </div>
            </div>
            
            <!-- Backup Status -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-cloud-download"></i> Backup Status</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div>
                            <p class="mb-1"><strong>Last Backup:</strong></p>
                            <p class="text-muted mb-0">7 days ago</p>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-primary w-100"><i class="bi bi-download"></i> Create Backup Now</button>
                </div>
            </div>
            
            <!-- Help & Support -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-question-circle"></i> Help & Support</h5>
                </div>
                <div class="card-body">
                    <p><small>Need help with system settings?</small></p>
                    <a href="#" class="btn btn-sm btn-outline-primary w-100"><i class="bi bi-file-text"></i> Documentation</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Load system information
document.addEventListener('DOMContentLoaded', function() {
    fetch('index.php?controller=settings&action=apiGetSystemInfo')
        .then(response => response.json())
        .then(data => {
            let html = `
                <p><strong>PHP Version:</strong> <br><span class="text-muted">${data.php_version}</span></p>
                <p><strong>Server OS:</strong> <br><span class="text-muted">${data.server_os}</span></p>
                <p><strong>Database:</strong> <br><span class="text-muted">${data.database}</span></p>
                <p><strong>Max Upload:</strong> <br><span class="text-muted">${data.max_upload_size}</span></p>
                <p><strong>Memory Limit:</strong> <br><span class="text-muted">${data.memory_limit}</span></p>
                <p><strong>Server Time:</strong> <br><span class="text-muted">${data.server_time}</span></p>
            `;
            document.getElementById('systemInfo').innerHTML = html;
        })
        .catch(err => {
            document.getElementById('systemInfo').innerHTML = '<p class="text-danger"><i class="bi bi-exclamation-circle"></i> Error loading system info</p>';
        });
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
