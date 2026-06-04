<?php
namespace Classes;

use Config\Database;

class Audit {
    private $db;
    
    // Audit action IDs
    const ACTION_LOGIN = 1;
    const ACTION_LOGOUT = 2;
    const ACTION_CREATE = 3;
    const ACTION_UPDATE = 4;
    const ACTION_DELETE = 5;
    const ACTION_VIEW = 6;
    const ACTION_EXPORT = 7;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Log an action
     * @param int $userId User ID who performed the action
     * @param int $actionId Action ID (use class constants)
     * @param string $tableName Name of the affected table
     * @param int|null $recordId ID of the affected record
     * @param string|null $changes Description of changes
     * @param string|null $ipAddress IP address of the user
     * @return int|false Last insert ID or false on failure
     */
    public function log($userId, $actionId, $tableName, $recordId = null, $changes = null, $ipAddress = null) {
        if ($ipAddress === null) {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        
        $data = [
            'user_id' => $userId,
            'audit_action_id' => $actionId,
            'table_name' => $tableName,
            'record_id' => $recordId,
            'changes' => $changes,
            'ip_address' => $ipAddress,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('audit_logs', $data);
    }
    
    /**
     * Log a login action
     * @param int $userId User ID
     * @param string|null $ipAddress IP address
     * @return int|false
     */
    public function logLogin($userId, $ipAddress = null) {
        return $this->log($userId, self::ACTION_LOGIN, 'users', $userId, 'User logged in', $ipAddress);
    }
    
    /**
     * Log a logout action
     * @param int $userId User ID
     * @param string|null $ipAddress IP address
     * @return int|false
     */
    public function logLogout($userId, $ipAddress = null) {
        return $this->log($userId, self::ACTION_LOGOUT, 'users', $userId, 'User logged out', $ipAddress);
    }
    
    /**
     * Log a create action
     * @param int $userId User ID
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @param string $changes Description of what was created
     * @return int|false
     */
    public function logCreate($userId, $tableName, $recordId, $changes) {
        return $this->log($userId, self::ACTION_CREATE, $tableName, $recordId, $changes);
    }
    
    /**
     * Log an update action
     * @param int $userId User ID
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @param string $changes Description of what was updated
     * @return int|false
     */
    public function logUpdate($userId, $tableName, $recordId, $changes) {
        return $this->log($userId, self::ACTION_UPDATE, $tableName, $recordId, $changes);
    }
    
    /**
     * Log a delete action
     * @param int $userId User ID
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @param string $changes Description of what was deleted
     * @return int|false
     */
    public function logDelete($userId, $tableName, $recordId, $changes) {
        return $this->log($userId, self::ACTION_DELETE, $tableName, $recordId, $changes);
    }
    
    /**
     * Log a view action
     * @param int $userId User ID
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @return int|false
     */
    public function logView($userId, $tableName, $recordId) {
        return $this->log($userId, self::ACTION_VIEW, $tableName, $recordId, 'Record viewed');
    }
    
    /**
     * Log an export action
     * @param int $userId User ID
     * @param string $tableName Table name (or report name)
     * @param string $changes Description of what was exported
     * @return int|false
     */
    public function logExport($userId, $tableName, $changes) {
        return $this->log($userId, self::ACTION_EXPORT, $tableName, null, $changes);
    }
    
    /**
     * Get audit log by ID
     * @param int $logId Log ID
     * @return array|null Log data
     */
    public function getById($logId) {
        $sql = "SELECT a.*, u.username, u.full_name, ac.action_name
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE a.log_id = :log_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':log_id' => $logId]);
        return $stmt->fetch();
    }
    
    /**
     * Get all audit logs with filters
     * @param array $filters Filters (user_id, action_id, table_name, date_from, date_to, search)
     * @param int $limit Limit number of records
     * @param int $offset Offset for pagination
     * @return array List of audit logs
     */
    public function getAll($filters = [], $limit = 100, $offset = 0) {
        $sql = "SELECT a.*, u.username, u.full_name, ac.action_name
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND a.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }
        if (!empty($filters['action_id'])) {
            $sql .= " AND a.audit_action_id = :action_id";
            $params[':action_id'] = $filters['action_id'];
        }
        if (!empty($filters['table_name'])) {
            $sql .= " AND a.table_name = :table_name";
            $params[':table_name'] = $filters['table_name'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(a.timestamp) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(a.timestamp) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE :search OR a.changes LIKE :search OR a.table_name LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        $sql .= " ORDER BY a.timestamp DESC LIMIT :limit OFFSET :offset";
        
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
     * Get audit logs count with filters
     * @param array $filters Filters (user_id, action_id, table_name, date_from, date_to, search)
     * @return int Total count
     */
    public function getCount($filters = []) {
        $sql = "SELECT COUNT(*) as count
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND a.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }
        if (!empty($filters['action_id'])) {
            $sql .= " AND a.audit_action_id = :action_id";
            $params[':action_id'] = $filters['action_id'];
        }
        if (!empty($filters['table_name'])) {
            $sql .= " AND a.table_name = :table_name";
            $params[':table_name'] = $filters['table_name'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= " AND DATE(a.timestamp) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND DATE(a.timestamp) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (u.username LIKE :search OR a.changes LIKE :search OR a.table_name LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'];
    }
    
    /**
     * Get audit logs by user
     * @param int $userId User ID
     * @param int $limit Limit number of records
     * @return array List of audit logs
     */
    public function getByUser($userId, $limit = 50) {
        return $this->getAll(['user_id' => $userId], $limit);
    }
    
    /**
     * Get audit logs by action
     * @param int $actionId Action ID
     * @param int $limit Limit number of records
     * @return array List of audit logs
     */
    public function getByAction($actionId, $limit = 50) {
        return $this->getAll(['action_id' => $actionId], $limit);
    }
    
    /**
     * Get audit logs by table
     * @param string $tableName Table name
     * @param int $limit Limit number of records
     * @return array List of audit logs
     */
    public function getByTable($tableName, $limit = 50) {
        return $this->getAll(['table_name' => $tableName], $limit);
    }
    
    /**
     * Get audit logs by date range
     * @param string $startDate Start date (Y-m-d)
     * @param string $endDate End date (Y-m-d)
     * @return array List of audit logs
     */
    public function getByDateRange($startDate, $endDate) {
        return $this->getAll(['date_from' => $startDate, 'date_to' => $endDate]);
    }
    
    /**
     * Get user activity summary
     * @param int|null $userId Optional user ID
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @return array Activity summary
     */
    public function getUserActivitySummary($userId = null, $startDate = null, $endDate = null) {
        $sql = "SELECT u.user_id, u.username, u.full_name,
                       COUNT(CASE WHEN a.audit_action_id = 1 THEN 1 END) as login_count,
                       COUNT(CASE WHEN a.audit_action_id = 2 THEN 1 END) as logout_count,
                       COUNT(CASE WHEN a.audit_action_id = 3 THEN 1 END) as create_count,
                       COUNT(CASE WHEN a.audit_action_id = 4 THEN 1 END) as update_count,
                       COUNT(CASE WHEN a.audit_action_id = 5 THEN 1 END) as delete_count,
                       COUNT(CASE WHEN a.audit_action_id = 6 THEN 1 END) as view_count,
                       COUNT(CASE WHEN a.audit_action_id = 7 THEN 1 END) as export_count,
                       COUNT(*) as total_actions,
                       MIN(a.timestamp) as first_action,
                       MAX(a.timestamp) as last_action
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                WHERE 1=1";
        $params = [];
        
        if ($userId) {
            $sql .= " AND a.user_id = :user_id";
            $params[':user_id'] = $userId;
        }
        if ($startDate) {
            $sql .= " AND DATE(a.timestamp) >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND DATE(a.timestamp) <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $sql .= " GROUP BY u.user_id ORDER BY total_actions DESC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get table activity summary
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @return array Table activity summary
     */
    public function getTableActivitySummary($startDate = null, $endDate = null) {
        $sql = "SELECT table_name,
                       COUNT(*) as total_actions,
                       COUNT(CASE WHEN audit_action_id = 3 THEN 1 END) as creates,
                       COUNT(CASE WHEN audit_action_id = 4 THEN 1 END) as updates,
                       COUNT(CASE WHEN audit_action_id = 5 THEN 1 END) as deletes
                FROM audit_logs
                WHERE table_name IS NOT NULL";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND DATE(timestamp) >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND DATE(timestamp) <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $sql .= " GROUP BY table_name ORDER BY total_actions DESC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get daily activity summary
     * @param int $days Number of days to analyze
     * @return array Daily activity summary
     */
    public function getDailyActivitySummary($days = 30) {
        $sql = "SELECT DATE(timestamp) as date,
                       COUNT(*) as total_actions,
                       COUNT(DISTINCT user_id) as active_users,
                       COUNT(CASE WHEN audit_action_id = 1 THEN 1 END) as logins,
                       COUNT(CASE WHEN audit_action_id = 3 THEN 1 END) as creates,
                       COUNT(CASE WHEN audit_action_id = 4 THEN 1 END) as updates,
                       COUNT(CASE WHEN audit_action_id = 5 THEN 1 END) as deletes
                FROM audit_logs
                WHERE timestamp >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                GROUP BY DATE(timestamp)
                ORDER BY date DESC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':days', $days, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get action types for dropdown
     * @return array List of action types
     */
    public function getActionTypes() {
        return $this->db->select('audit_actions', '*', '1=1 ORDER BY audit_action_id');
    }
    
    /**
     * Get action name by ID
     * @param int $actionId Action ID
     * @return string|null Action name
     */
    public function getActionName($actionId) {
        $action = $this->db->selectOne('audit_actions', 'action_name', 'audit_action_id = :id', [':id' => $actionId]);
        return $action ? $action['action_name'] : null;
    }
    
    /**
     * Clean up old audit logs
     * @param int $days Keep logs newer than this many days
     * @return int Number of deleted records
     */
    public function cleanupOldLogs($days = 90) {
        $sql = "DELETE FROM audit_logs WHERE timestamp < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':days', $days, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }
    
    /**
     * Export audit logs to CSV
     * @param array $logs List of audit logs
     * @return string CSV content
     */
    public function exportToCSV($logs) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['Log ID', 'Timestamp', 'User', 'Action', 'Table', 'Record ID', 'Changes', 'IP Address']);
        
        foreach ($logs as $log) {
            fputcsv($output, [
                $log['log_id'],
                $log['timestamp'],
                $log['username'] . ' (' . $log['full_name'] . ')',
                $log['action_name'],
                $log['table_name'],
                $log['record_id'],
                $log['changes'],
                $log['ip_address']
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get recent user sessions (logins)
     * @param int $limit Number of records
     * @return array Recent logins
     */
    public function getRecentLogins($limit = 20) {
        $sql = "SELECT a.*, u.username, u.full_name
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                WHERE a.audit_action_id = 1
                ORDER BY a.timestamp DESC
                LIMIT :limit";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get user login history
     * @param int $userId User ID
     * @param int $limit Number of records
     * @return array Login history
     */
    public function getUserLoginHistory($userId, $limit = 20) {
        $sql = "SELECT a.*, u.username, u.full_name
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                WHERE a.user_id = :user_id AND a.audit_action_id = 1
                ORDER BY a.timestamp DESC
                LIMIT :limit";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Check if user has suspicious activity
     * @param int $userId User ID
     * @param int $hours Hours to check
     * @return bool True if suspicious activity detected
     */
    public function hasSuspiciousActivity($userId, $hours = 24) {
        // Check for multiple failed logins (if implemented)
        // Check for many delete operations
        $sql = "SELECT COUNT(*) as count
                FROM audit_logs
                WHERE user_id = :user_id
                AND audit_action_id = 5
                AND timestamp >= DATE_SUB(NOW(), INTERVAL :hours HOUR)";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':hours', $hours, \PDO::PARAM_INT);
        $stmt->execute();
        $deleteCount = $stmt->fetch()['count'];
        
        // More than 50 deletes in 24 hours is suspicious
        return $deleteCount > 50;
    }
    
    /**
     * Get audit trail for a specific record
     * @param string $tableName Table name
     * @param int $recordId Record ID
     * @return array Audit trail
     */
    public function getRecordAuditTrail($tableName, $recordId) {
        $sql = "SELECT a.*, u.username, u.full_name, ac.action_name
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE a.table_name = :table_name AND a.record_id = :record_id
                ORDER BY a.timestamp ASC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([
            ':table_name' => $tableName,
            ':record_id' => $recordId
        ]);
        return $stmt->fetchAll();
    }
}