<?php
namespace Classes;

use Config\Database;

class Notification {
    private $db;
    private $audit;

    // Notification type constants
    const TYPE_DELAY = 1;
    const TYPE_CONFLICT = 2;
    const TYPE_MAINTENANCE_DUE = 3;
    const TYPE_IDLE_VEHICLE = 4;
    const TYPE_UNDERUTILIZATION = 5;
    const TYPE_SCHEDULE_CHANGE = 6;

    // Priority constants
    const PRIORITY_HIGH = 1;
    const PRIORITY_MEDIUM = 2;
    const PRIORITY_LOW = 3;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->audit = new Audit();
    }

    /**
     * Create a notification for a user
     */
    public function create($userId, $typeId, $title, $message, $priorityId = self::PRIORITY_MEDIUM) {
        $data = [
            'user_id' => $userId,
            'notification_type_id' => $typeId,
            'title' => $title,
            'message' => $message,
            'priority_id' => $priorityId,
            'status_id' => 1, // unread
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $notificationId = $this->db->insert('notifications', $data);
        
        // Log notification creation
        $this->audit->logCreate($_SESSION['user_id'] ?? 0, 'notifications', $notificationId, "Created notification for user ID: $userId");
        
        return $notificationId;
    }

    /**
     * Create notification for multiple users
     */
    public function createForUsers($userIds, $typeId, $title, $message, $priorityId = self::PRIORITY_MEDIUM) {
        $created = 0;
        foreach ($userIds as $userId) {
            $this->create($userId, $typeId, $title, $message, $priorityId);
            $created++;
        }
        return $created;
    }

    /**
     * Create delay notification for a trip
     */
    public function notifyTripDelay($userId, $tripId, $routeName, $delayMinutes) {
        $title = "Trip Delay Alert";
        $message = "Trip on route '$routeName' is delayed by $delayMinutes minutes.";
        return $this->create($userId, self::TYPE_DELAY, $title, $message, self::PRIORITY_HIGH);
    }

    /**
     * Create schedule conflict notification
     */
    public function notifyScheduleConflict($userId, $busNumber, $driverName, $date, $time) {
        $title = "Schedule Conflict Detected";
        $message = "Conflict detected for bus '$busNumber' and driver '$driverName' on $date at $time.";
        return $this->create($userId, self::TYPE_CONFLICT, $title, $message, self::PRIORITY_HIGH);
    }

    /**
     * Create maintenance due notification
     */
    public function notifyMaintenanceDue($userId, $busNumber, $maintenanceType, $dueDate) {
        $title = "Maintenance Due Reminder";
        $message = "Bus '$busNumber' requires $maintenanceType maintenance by $dueDate.";
        $priority = (strtotime($dueDate) - time()) / 86400 < 3 ? self::PRIORITY_HIGH : self::PRIORITY_MEDIUM;
        return $this->create($userId, self::TYPE_MAINTENANCE_DUE, $title, $message, $priority);
    }

    /**
     * Create idle vehicle notification
     */
    public function notifyIdleVehicle($userId, $busNumber, $daysIdle) {
        $title = "Idle Vehicle Alert";
        $message = "Bus '$busNumber' has been idle for $daysIdle days. Consider reassigning.";
        return $this->create($userId, self::TYPE_IDLE_VEHICLE, $title, $message, self::PRIORITY_MEDIUM);
    }

    /**
     * Create underutilization notification
     */
    public function notifyUnderutilization($userId, $busNumber, $utilizationRate) {
        $title = "Vehicle Underutilization Alert";
        $message = "Bus '$busNumber' has a utilization rate of only $utilizationRate% over the last 30 days.";
        return $this->create($userId, self::TYPE_UNDERUTILIZATION, $title, $message, self::PRIORITY_LOW);
    }

    /**
     * Create schedule change notification
     */
    public function notifyScheduleChange($userId, $routeName, $date, $oldTime, $newTime) {
        $title = "Schedule Change Notification";
        $message = "Schedule for route '$routeName' on $date has been changed from $oldTime to $newTime.";
        return $this->create($userId, self::TYPE_SCHEDULE_CHANGE, $title, $message, self::PRIORITY_MEDIUM);
    }

    /**
     * Get all notifications for a user
     */
    public function getUserNotifications($userId, $limit = 50, $offset = 0) {
        $sql = "SELECT n.*, nt.type_name, np.priority_name, np.priority_level, ns.status_name
                FROM notifications n
                JOIN notification_types nt ON n.notification_type_id = nt.notification_type_id
                JOIN notification_priority np ON n.priority_id = np.priority_id
                JOIN notification_status ns ON n.status_id = ns.notification_status_id
                WHERE n.user_id = :user_id
                ORDER BY n.created_at DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Get unread count for a user
     */
    public function getUnreadCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND status_id = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }
}