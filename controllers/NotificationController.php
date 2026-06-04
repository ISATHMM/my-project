<?php
namespace Controllers;

use Classes\Auth;
use Classes\Audit;
use Config\Database;

class NotificationController {
    private $auth;
    private $audit;
    private $db;

    public function __construct() {
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }

    /**
     * List all notifications for current user
     */
    public function index() {
        $this->auth->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $statusFilter = $_GET['status'] ?? '';
        $typeFilter = $_GET['type'] ?? '';
        $priorityFilter = $_GET['priority'] ?? '';
        $limit = $_GET['limit'] ?? 50;
        $page = $_GET['page'] ?? 1;
        $offset = ($page - 1) * $limit;
        
        $notifications = $this->getUserNotifications($userId, $statusFilter, $typeFilter, $priorityFilter, $limit, $offset);
        $totalCount = $this->getUserNotificationsCount($userId, $statusFilter, $typeFilter, $priorityFilter);
        $totalPages = ceil($totalCount / $limit);
        
        // Get filter data
        $types = $this->db->select('notification_types', '*', '1=1');
        $priorities = $this->db->select('notification_priority', '*', '1=1');
        $statuses = $this->db->select('notification_status', '*', '1=1');
        
        $unreadCount = $this->getUnreadCount($userId);
        $unresolvedCount = $this->getUnresolvedCount($userId);
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/notifications/index.php';
    }

    /**
     * View single notification
     */
    public function view() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $notification = $this->getNotificationById($id);
        
        if (!$notification) {
            $_SESSION['error'] = "Notification not found!";
            header("Location: index.php?controller=notification&action=index");
            exit();
        }
        
        // Mark as read if not already
        if ($notification['status_id'] == 1) { // unread
            $this->markAsRead($id);
            $notification['status_name'] = 'read';
        }
        
        include __DIR__ . '/../views/notifications/view.php';
    }

    /**
     * Mark notification as read
     */
    public function markRead() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $result = $this->markAsRead($id);
        
        if ($result) {
            $_SESSION['success'] = "Notification marked as read.";
        } else {
            $_SESSION['error'] = "Failed to mark notification as read.";
        }
        
        header("Location: index.php?controller=notification&action=index");
        exit();
    }

    /**
     * Mark notification as acknowledged
     */
    public function markAcknowledged() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $result = $this->markAsAcknowledged($id);
        
        if ($result) {
            $_SESSION['success'] = "Notification acknowledged.";
        } else {
            $_SESSION['error'] = "Failed to acknowledge notification.";
        }
        
        header("Location: index.php?controller=notification&action=view&id=$id");
        exit();
    }

    /**
     * Mark notification as resolved
     */
    public function markResolved() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $result = $this->markAsResolved($id);
        
        if ($result) {
            $_SESSION['success'] = "Notification marked as resolved.";
        } else {
            $_SESSION['error'] = "Failed to mark notification as resolved.";
        }
        
        header("Location: index.php?controller=notification&action=index");
        exit();
    }

    /**
     * Mark all notifications as read
     */
    public function markAllRead() {
        $this->auth->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $result = $this->markAllAsRead($userId);
        
        if ($result) {
            $_SESSION['success'] = "All notifications marked as read.";
        } else {
            $_SESSION['error'] = "Failed to mark notifications as read.";
        }
        
        header("Location: index.php?controller=notification&action=index");
        exit();
    }

    /**
     * Delete notification
     */
    public function delete() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $result = $this->deleteNotification($id);
        
        if ($result) {
            $_SESSION['success'] = "Notification deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete notification.";
        }
        
        header("Location: index.php?controller=notification&action=index");
        exit();
    }

    /**
     * Get unread count for badge (AJAX)
     */
    public function apiGetUnreadCount() {
        $this->auth->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $count = $this->getUnreadCount($userId);
        
        header('Content-Type: application/json');
        echo json_encode(['unread_count' => $count]);
        exit();
    }

    /**
     * Get recent notifications for dropdown (AJAX)
     */
    public function apiGetRecent() {
        $this->auth->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $limit = $_GET['limit'] ?? 10;
        
        $notifications = $this->getRecentNotifications($userId, $limit);
        
        header('Content-Type: application/json');
        echo json_encode($notifications);
        exit();
    }

    /**
     * Get all notifications for current user (AJAX)
     */
    public function apiGetAll() {
        $this->auth->requireLogin();
        
        $userId = $_SESSION['user_id'];
        $statusFilter = $_GET['status'] ?? '';
        $limit = $_GET['limit'] ?? 50;
        
        $notifications = $this->getUserNotifications($userId, $statusFilter, '', '', $limit);
        
        header('Content-Type: application/json');
        echo json_encode($notifications);
        exit();
    }

    // ==================== DATABASE METHODS ====================

    /**
     * Get user notifications with filters
     */
    private function getUserNotifications($userId, $statusFilter = '', $typeFilter = '', $priorityFilter = '', $limit = 50, $offset = 0) {
        $sql = "SELECT n.*, nt.type_name, np.priority_name, np.priority_level, ns.status_name
                FROM notifications n
                JOIN notification_types nt ON n.notification_type_id = nt.notification_type_id
                JOIN notification_priority np ON n.priority_id = np.priority_id
                JOIN notification_status ns ON n.status_id = ns.notification_status_id
                WHERE n.user_id = :user_id";
        $params = [':user_id' => $userId];
        
        if ($statusFilter) {
            $sql .= " AND n.status_id = :status_id";
            $params[':status_id'] = $statusFilter;
        }
        if ($typeFilter) {
            $sql .= " AND n.notification_type_id = :type_id";
            $params[':type_id'] = $typeFilter;
        }
        if ($priorityFilter) {
            $sql .= " AND n.priority_id = :priority_id";
            $params[':priority_id'] = $priorityFilter;
        }
        
        $sql .= " ORDER BY n.priority_level DESC, n.created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get user notifications count
     */
    private function getUserNotificationsCount($userId, $statusFilter = '', $typeFilter = '', $priorityFilter = '') {
        $sql = "SELECT COUNT(*) as count FROM notifications n WHERE n.user_id = :user_id";
        $params = [':user_id' => $userId];
        
        if ($statusFilter) {
            $sql .= " AND n.status_id = :status_id";
            $params[':status_id'] = $statusFilter;
        }
        if ($typeFilter) {
            $sql .= " AND n.notification_type_id = :type_id";
            $params[':type_id'] = $typeFilter;
        }
        if ($priorityFilter) {
            $sql .= " AND n.priority_id = :priority_id";
            $params[':priority_id'] = $priorityFilter;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'];
    }

    /**
     * Get notification by ID
     */
    private function getNotificationById($id) {
        $sql = "SELECT n.*, nt.type_name, np.priority_name, np.priority_level, ns.status_name
                FROM notifications n
                JOIN notification_types nt ON n.notification_type_id = nt.notification_type_id
                JOIN notification_priority np ON n.priority_id = np.priority_id
                JOIN notification_status ns ON n.status_id = ns.notification_status_id
                WHERE n.notification_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Get unread count for user
     */
    private function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND status_id = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get unresolved count (unread or read but not acknowledged/resolved)
     */
    private function getUnresolvedCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND status_id IN (1,2)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get recent notifications for dropdown
     */
    private function getRecentNotifications($userId, $limit = 10) {
        $sql = "SELECT n.*, nt.type_name, np.priority_name, np.priority_level, ns.status_name
                FROM notifications n
                JOIN notification_types nt ON n.notification_type_id = nt.notification_type_id
                JOIN notification_priority np ON n.priority_id = np.priority_id
                JOIN notification_status ns ON n.status_id = ns.notification_status_id
                WHERE n.user_id = :user_id
                ORDER BY n.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Mark notification as read
     */
    private function markAsRead($id) {
        $sql = "UPDATE notifications SET status_id = 2 WHERE notification_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            $this->audit->logUpdate($_SESSION['user_id'], 'notifications', $id, "Marked notification as read");
        }
        return $result;
    }

    /**
     * Mark notification as acknowledged
     */
    private function markAsAcknowledged($id) {
        $sql = "UPDATE notifications SET status_id = 3 WHERE notification_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            $this->audit->logUpdate($_SESSION['user_id'], 'notifications', $id, "Acknowledged notification");
        }
        return $result;
    }

    /**
     * Mark notification as resolved
     */
    private function markAsResolved($id) {
        $sql = "UPDATE notifications SET status_id = 4, resolved_at = NOW() WHERE notification_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            $this->audit->logUpdate($_SESSION['user_id'], 'notifications', $id, "Resolved notification");
        }
        return $result;
    }

    /**
     * Mark all notifications as read for user
     */
    private function markAllAsRead($userId) {
        $sql = "UPDATE notifications SET status_id = 2 WHERE user_id = :user_id AND status_id = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $result = $stmt->execute([':user_id' => $userId]);
        
        if ($result) {
            $this->audit->logUpdate($_SESSION['user_id'], 'notifications', null, "Marked all notifications as read");
        }
        return $result;
    }

    /**
     * Delete notification
     */
    private function deleteNotification($id) {
        $sql = "DELETE FROM notifications WHERE notification_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $result = $stmt->execute([':id' => $id]);
        
        if ($result) {
            $this->audit->logDelete($_SESSION['user_id'], 'notifications', $id, "Deleted notification");
        }
        return $result;
    }
}