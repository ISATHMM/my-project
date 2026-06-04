        </div> <!-- Close row -->
    </div> <!-- Close container-fluid -->
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() { 
                    if (alert && alert.remove) alert.remove(); 
                }, 500);
            });
        }, 5000);
        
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
</body>
</html>