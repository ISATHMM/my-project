<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-bell"></i> Notifications</h2>
        <div>
            <?php if($unreadCount > 0): ?>
                <span class="badge bg-danger fs-6"><?= $unreadCount ?> Unread</span>
            <?php endif; ?>
            <a href="index.php?controller=notification&action=markAllRead" class="btn btn-outline-secondary ms-2">
                <i class="bi bi-envelope-open"></i> Mark All Read
            </a>
        </div>
    </div>
    
    <!-- Filter Tabs (matches old code style) -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= ($statusFilter == '' || $statusFilter == 'all') ? 'active' : '' ?>" 
               href="?controller=notification&action=index&status=all">
                All
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter == 'unread' ? 'active' : '' ?>" 
               href="?controller=notification&action=index&status=unread">
                Unread
                <?php if($unreadCount > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter == 'acknowledged' ? 'active' : '' ?>" 
               href="?controller=notification&action=index&status=acknowledged">
                Acknowledged
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter == 'resolved' ? 'active' : '' ?>" 
               href="?controller=notification&action=index&status=resolved">
                Resolved
            </a>
        </li>
    </ul>
    
    <!-- Notifications List -->
    <div class="card">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> Notification History</h5>
        </div>
        <div class="card-body p-0">
            <?php if(empty($notifications)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-bell-slash" style="font-size: 3rem; color: #ccc;"></i>
                    <p class="mt-3 text-muted">No notifications found.</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach($notifications as $notif): ?>
                        <div class="list-group-item <?= $notif['status_name'] == 'unread' ? 'list-group-item-warning' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2 flex-wrap gap-2">
                                        <h6 class="mb-0"><?= htmlspecialchars($notif['title']) ?></h6>
                                        <?php if($notif['priority_name'] == 'high'): ?>
                                            <span class="badge bg-danger">High Priority</span>
                                        <?php elseif($notif['priority_name'] == 'medium'): ?>
                                            <span class="badge bg-warning text-dark">Medium Priority</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Low Priority</span>
                                        <?php endif; ?>
                                        <span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $notif['type_name'])) ?></span>
                                        <?php if($notif['status_name'] == 'unread'): ?>
                                            <span class="badge bg-primary">New</span>
                                        <?php elseif($notif['status_name'] == 'acknowledged'): ?>
                                            <span class="badge bg-success">Acknowledged</span>
                                        <?php elseif($notif['status_name'] == 'resolved'): ?>
                                            <span class="badge bg-secondary">Resolved</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="mb-1"><?= nl2br(htmlspecialchars($notif['message'])) ?></p>
                                    <small class="text-muted">
                                        <i class="bi bi-clock"></i> Received: <?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?>
                                        <?php if($notif['resolved_at']): ?>
                                            | Resolved: <?= date('M d, Y h:i A', strtotime($notif['resolved_at'])) ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <div class="btn-group ms-3">
                                    <a href="index.php?controller=notification&action=view&id=<?= $notif['notification_id'] ?>" 
                                       class="btn btn-sm btn-info" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if($notif['status_name'] == 'unread'): ?>
                                        <a href="index.php?controller=notification&action=markRead&id=<?= $notif['notification_id'] ?>" 
                                           class="btn btn-sm btn-secondary" title="Mark as Read">
                                            <i class="bi bi-envelope-open"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if($notif['status_name'] == 'unread' || $notif['status_name'] == 'read'): ?>
                                        <a href="index.php?controller=notification&action=markAcknowledged&id=<?= $notif['notification_id'] ?>" 
                                           class="btn btn-sm btn-warning" title="Acknowledge"
                                           onclick="return confirm('Acknowledge this notification?')">
                                            <i class="bi bi-check2-circle"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if($notif['status_name'] == 'acknowledged'): ?>
                                        <a href="index.php?controller=notification&action=markResolved&id=<?= $notif['notification_id'] ?>" 
                                           class="btn btn-sm btn-success" title="Mark as Resolved"
                                           onclick="return confirm('Mark this notification as resolved?')">
                                            <i class="bi bi-check-all"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="index.php?controller=notification&action=delete&id=<?= $notif['notification_id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Delete this notification permanently?')" 
                                       title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if(isset($totalPages) && $totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?controller=notification&action=index&page=<?= $i ?>&status=<?= $statusFilter ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script>
// Auto-refresh unread count every 30 seconds
setInterval(function() {
    fetch('index.php?controller=notification&action=apiGetUnreadCount')
        .then(response => response.json())
        .then(data => {
            const unreadCount = data.unread_count;
            const badge = document.querySelector('.badge.bg-danger.fs-6');
            if (badge && unreadCount > 0) {
                badge.textContent = unreadCount + ' Unread';
                badge.style.display = 'inline-block';
            } else if (badge) {
                badge.style.display = 'none';
            }
            
            // Update tab badge
            const unreadTab = document.querySelector('a[href*="status=unread"] .badge');
            if (unreadTab) {
                if (unreadCount > 0) {
                    unreadTab.textContent = unreadCount;
                    unreadTab.style.display = 'inline-block';
                } else {
                    unreadTab.style.display = 'none';
                }
            }
        })
        .catch(err => console.log('Error fetching unread count:', err));
}, 30000);
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>