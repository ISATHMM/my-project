<?php
// Role-based sidebar - automatically detects user role from session
$role = $_SESSION['role'] ?? 'staff';
?>

<div class="col-md-2 sidebar p-3">
    <nav class="nav flex-column">
        <!-- Dashboard - Common for all -->
        <a class="nav-link <?= strpos($_GET['controller'] ?? '', 'dashboard') !== false ? 'active' : '' ?>" 
           href="index.php?controller=dashboard&action=index">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <?php if($role == 'admin'): ?>
            <!-- Admin Navigation -->
            <a class="nav-link" href="index.php?controller=user&action=index">
                <i class="bi bi-people"></i> User Management
            </a>
            <a class="nav-link" href="index.php?controller=depot&action=index">
                <i class="bi bi-building"></i> Depot Management
            </a>
            <a class="nav-link" href="index.php?controller=depotAssignment&action=index">
                <i class="bi bi-link-45deg"></i> User-Depot Assignment
            </a>
            <a class="nav-link" href="index.php?controller=route&action=index">
                <i class="bi bi-map"></i> Route Management
            </a>
            <a class="nav-link" href="index.php?controller=bus&action=index">
                <i class="bi bi-bus-front"></i> Bus Management
            </a>
            <a class="nav-link" href="index.php?controller=driver&action=index">
                <i class="bi bi-people"></i> Driver Management
            </a>
            <a class="nav-link" href="index.php?controller=audit&action=index">
                <i class="bi bi-journal-text"></i> Audit Logs
            </a>
            <a class="nav-link" href="index.php?controller=report&action=index">
                <i class="bi bi-graph-up"></i> Reports
            </a>
            <a class="nav-link" href="index.php?controller=settings&action=index">
                <i class="bi bi-gear"></i> System Settings
            </a>
            
        <?php elseif($role == 'supervisor'): ?>
            <!-- Supervisor Navigation -->
            <a class="nav-link" href="index.php?controller=user&action=supervisorIndex">
                <i class="bi bi-people"></i> User Management
            </a>
            <a class="nav-link" href="index.php?controller=driver&action=supervisorIndex">
                <i class="bi bi-people"></i> Driver Management
            </a>
            <a class="nav-link" href="index.php?controller=schedule&action=index">
                <i class="bi bi-calendar"></i> Schedule Management
            </a>
            <a class="nav-link" href="index.php?controller=fuel&action=index">
                <i class="bi bi-fuel-pump"></i> Fuel Management
            </a>
            <a class="nav-link" href="index.php?controller=maintenance&action=index">
                <i class="bi bi-tools"></i> Maintenance
            </a>
            <a class="nav-link" href="index.php?controller=report&action=index">
                <i class="bi bi-graph-up"></i> Reports
            </a>
            <a class="nav-link" href="index.php?controller=notification&action=index">
                <i class="bi bi-bell"></i> Notifications
            </a>
            
        <?php elseif($role == 'staff'): ?>
            <!-- Staff Navigation -->
            <a class="nav-link" href="index.php?controller=schedule&action=index">
                <i class="bi bi-calendar"></i> Schedule Management
            </a>
            <a class="nav-link" href="index.php?controller=schedule&action=calendar">
                <i class="bi bi-calendar-week"></i> Calendar View
            </a>
            <a class="nav-link" href="index.php?controller=fuel&action=index">
                <i class="bi bi-fuel-pump"></i> Fuel Management
            </a>
            <a class="nav-link" href="index.php?controller=maintenance&action=index">
                <i class="bi bi-tools"></i> Maintenance
            </a>
            <a class="nav-link" href="index.php?controller=trip&action=index">
                <i class="bi bi-bus-front"></i> Trip Monitoring
            </a>
            <a class="nav-link" href="index.php?controller=report&action=index">
                <i class="bi bi-graph-up"></i> Reports
            </a>
            <a class="nav-link" href="index.php?controller=notification&action=index">
                <i class="bi bi-bell"></i> Notifications
            </a>
            
        <?php elseif($role == 'driver'): ?>
            <!-- Driver Navigation -->
            <a class="nav-link" href="index.php?controller=dashboard&action=driver">
                <i class="bi bi-speedometer2"></i> My Dashboard
            </a>
            <a class="nav-link" href="index.php?controller=profile&action=index">
                <i class="bi bi-person-circle"></i> My Profile
            </a>
            <a class="nav-link" href="index.php?controller=trip&action=myTrips">
                <i class="bi bi-bus-front"></i> My Trips
            </a>
            <a class="nav-link" href="index.php?controller=notification&action=index">
                <i class="bi bi-bell"></i> Notifications
            </a>
        <?php endif; ?>
    </nav>
    
    <hr class="text-white">
    
    <a class="nav-link text-white" href="logout.php">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>
</div>

<script>
// Load recent notifications for dropdown
function loadRecentNotifications() {
    fetch('index.php?controller=notification&action=apiGetRecent&limit=5')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('recentNotifications');
            if (container) {
                if (!data || data.length === 0) {
                    container.innerHTML = '<div class="dropdown-item text-muted text-center">No notifications</div>';
                } else {
                    let html = '';
                    data.forEach(notif => {
                        const bgClass = notif.status_name === 'unread' ? 'bg-light' : '';
                        html += `<a class="dropdown-item notification-item ${bgClass}" href="index.php?controller=notification&action=view&id=${notif.notification_id}">
                                    <div><strong>${escapeHtml(notif.title)}</strong></div>
                                    <div class="small text-muted">${escapeHtml(notif.message.substring(0, 50))}...</div>
                                    <div class="small text-muted"><i class="bi bi-clock"></i> ${formatDate(notif.created_at)}</div>
                                </a><div class="dropdown-divider"></div>`;
                    });
                    container.innerHTML = html;
                }
            }
        })
        .catch(err => console.log('Error loading notifications:', err));
}

// Load unread count
function loadUnreadCount() {
    fetch('index.php?controller=notification&action=apiGetUnreadCount')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(err => console.log('Error loading unread count:', err));
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    const diffDays = Math.floor(diffMs / 86400000);
    
    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} min ago`;
    if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
    return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
}

// Load notifications on page load
document.addEventListener('DOMContentLoaded', function() {
    loadRecentNotifications();
    loadUnreadCount();
    
    // Refresh every 60 seconds
    setInterval(() => {
        loadRecentNotifications();
        loadUnreadCount();
    }, 60000);
});
</script> 