<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-envelope-paper"></i> Notification Details</h2>
        <a href="index.php?controller=notification&action=index" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Notifications
        </a>
    </div>
    
    <div class="card">
        <div class="card-header bg-dark text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?= htmlspecialchars($notification['title']) ?></h5>
                <div>
                    <?php if($notification['priority_name'] == 'high'): ?>
                        <span class="badge bg-danger">High Priority</span>
                    <?php elseif($notification['priority_name'] == 'medium'): ?>
                        <span class="badge bg-warning text-dark">Medium Priority</span>
                    <?php else: ?>
                        <span class="badge bg-info">Low Priority</span>
                    <?php endif; ?>
                    <span class="badge bg-secondary"><?= ucfirst(str_replace('_', ' ', $notification['type_name'])) ?></span>
                    <span class="badge <?= $notification['status_name'] == 'unread' ? 'bg-primary' : ($notification['status_name'] == 'acknowledged' ? 'bg-success' : 'bg-secondary') ?>">
                        <?= ucfirst($notification['status_name']) ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="mb-4">
                <p class="lead"><?= nl2br(htmlspecialchars($notification['message'])) ?></p>
            </div>
            
            <hr>
            
            <div class="row">
                <div class="col-md-6">
                    <p><strong><i class="bi bi-clock"></i> Created:</strong> <?= date('F d, Y h:i:s A', strtotime($notification['created_at'])) ?></p>
                </div>
                <div class="col-md-6">
                    <?php if($notification['resolved_at']): ?>
                        <p><strong><i class="bi bi-check-circle"></i> Resolved:</strong> <?= date('F d, Y h:i:s A', strtotime($notification['resolved_at'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white">
            <div class="d-flex gap-2">
                <?php if($notification['status_name'] == 'unread'): ?>
                    <a href="index.php?controller=notification&action=markRead&id=<?= $notification['notification_id'] ?>" class="btn btn-secondary">
                        <i class="bi bi-envelope-open"></i> Mark as Read
                    </a>
                <?php endif; ?>
                
                <?php if($notification['status_name'] == 'read'): ?>
                    <a href="index.php?controller=notification&action=markAcknowledged&id=<?= $notification['notification_id'] ?>" class="btn btn-success">
                        <i class="bi bi-check2-circle"></i> Acknowledge
                    </a>
                <?php endif; ?>
                
                <?php if(in_array($notification['status_name'], ['unread', 'read', 'acknowledged'])): ?>
                    <a href="index.php?controller=notification&action=markResolved&id=<?= $notification['notification_id'] ?>" class="btn btn-primary">
                        <i class="bi bi-check-all"></i> Mark as Resolved
                    </a>
                <?php endif; ?>
                
                <a href="index.php?controller=notification&action=delete&id=<?= $notification['notification_id'] ?>" 
                   class="btn btn-danger" 
                   onclick="return confirm('Delete this notification?')">
                    <i class="bi bi-trash"></i> Delete
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>