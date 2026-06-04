<?php
namespace Controllers;

use Classes\Audit;
use Classes\Auth;
use Config\Database;

class AuditController {
    private $audit;
    private $auth;
    private $db;

    public function __construct() {
        $this->audit = new Audit();
        $this->auth = new Auth();
        $this->db = Database::getInstance();
    }

    /**
     * List all audit logs with filters (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');

        // Get filter parameters
        $userId = $_GET['user_id'] ?? '';
        $actionId = $_GET['action_id'] ?? '';
        $tableName = $_GET['table_name'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $search = $_GET['search'] ?? '';
        $limit = $_GET['limit'] ?? 100;
        $page = $_GET['page'] ?? 1;
        $offset = ($page - 1) * $limit;

        $filters = [];
        if ($userId) $filters['user_id'] = $userId;
        if ($actionId) $filters['action_id'] = $actionId;
        if ($tableName) $filters['table_name'] = $tableName;
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($search) $filters['search'] = $search;

        $logs = $this->audit->getAll($filters, $limit, $offset);
        $totalCount = $this->audit->getCount($filters);
        $totalPages = ceil($totalCount / $limit);

        // Get filter data for dropdowns
        $users = $this->db->select('users', 'user_id, username, full_name', 'is_active = 1');
        $actionTypes = $this->audit->getActionTypes();
        
        // Get list of tables that have been logged
        $tables = $this->db->select('audit_logs', 'DISTINCT table_name', 'table_name IS NOT NULL');
        $tableNames = array_column($tables, 'table_name');

        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);

        include __DIR__ . '/../views/audit/index.php';
    }

    /**
     * View single audit log details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');

        $id = $_GET['id'] ?? 0;
        $log = $this->audit->getById($id);

        if (!$log) {
            $_SESSION['error'] = "Audit log not found!";
            header("Location: index.php?controller=audit&action=index");
            exit();
        }

        include __DIR__ . '/../views/audit/view.php';
    }

    /**
     * User activity summary report (Admin only)
     */
    public function userSummary() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? null;
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;

        $userSummary = $this->audit->getUserActivitySummary($userId, $startDate, $endDate);
        
        // Get all users for dropdown
        $users = $this->db->select('users', 'user_id, username, full_name', 'is_active = 1');

        include __DIR__ . '/../views/audit/user_summary.php';
    }

    /**
     * Table activity summary report (Admin only)
     */
    public function tableSummary() {
        $this->auth->requireRole('admin');

        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;

        $tableSummary = $this->audit->getTableActivitySummary($startDate, $endDate);
        
        // Get daily activity
        $dailyActivity = $this->audit->getDailyActivitySummary(30);

        include __DIR__ . '/../views/audit/table_summary.php';
    }

    /**
     * Recent logins report (Admin only)
     */
    public function recentLogins() {
        $this->auth->requireRole('admin');

        $limit = $_GET['limit'] ?? 50;
        $recentLogins = $this->audit->getRecentLogins($limit);

        include __DIR__ . '/../views/audit/recent_logins.php';
    }

    /**
     * User login history (Admin only)
     */
    public function userLoginHistory() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $limit = $_GET['limit'] ?? 50;
        
        if (!$userId) {
            $_SESSION['error'] = "User ID is required!";
            header("Location: index.php?controller=audit&action=index");
            exit();
        }
        
        $loginHistory = $this->audit->getUserLoginHistory($userId, $limit);
        $user = $this->db->selectOne('users', 'username, full_name', 'user_id = :id', [':id' => $userId]);

        include __DIR__ . '/../views/audit/user_login_history.php';
    }

    /**
     * Record audit trail for a specific record (Admin only)
     */
    public function recordTrail() {
        $this->auth->requireRole('admin');

        $tableName = $_GET['table'] ?? '';
        $recordId = $_GET['record_id'] ?? 0;

        if (!$tableName || !$recordId) {
            $_SESSION['error'] = "Table name and record ID are required!";
            header("Location: index.php?controller=audit&action=index");
            exit();
        }

        $auditTrail = $this->audit->getRecordAuditTrail($tableName, $recordId);
        
        // Get record details if possible
        $recordDetails = null;
        try {
            // Try to get record details from the actual table
            $recordDetails = $this->db->selectOne($tableName, '*', "$tableName" . "_id = :id", [':id' => $recordId]);
        } catch (\Exception $e) {
            // Table might not exist or doesn't follow naming convention
            $recordDetails = null;
        }

        include __DIR__ . '/../views/audit/record_trail.php';
    }

    /**
     * Export audit logs to CSV (Admin only)
     */
    public function export() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? '';
        $actionId = $_GET['action_id'] ?? '';
        $tableName = $_GET['table_name'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $search = $_GET['search'] ?? '';
        $limit = $_GET['limit'] ?? 10000; // High limit for export

        $filters = [];
        if ($userId) $filters['user_id'] = $userId;
        if ($actionId) $filters['action_id'] = $actionId;
        if ($tableName) $filters['table_name'] = $tableName;
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($search) $filters['search'] = $search;

        $logs = $this->audit->getAll($filters, $limit, 0);
        
        $csv = $this->exportToCSV($logs);

        // Log export action
        $this->audit->logExport(
            $_SESSION['user_id'],
            'audit_logs',
            'Exported audit logs to CSV'
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));

        echo $csv;
        exit();
    }

    /**
     * Clean up old audit logs (Admin only)
     */
    public function cleanup() {
        $this->auth->requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $days = $_POST['days'] ?? 90;
            
            if ($days < 30) {
                $_SESSION['error'] = "Cannot delete logs newer than 30 days for security reasons!";
            } else {
                $deletedCount = $this->audit->cleanupOldLogs($days);
                
                // Log the cleanup action
                $this->audit->log(
                    $_SESSION['user_id'],
                    $this->audit::ACTION_DELETE,
                    'audit_logs',
                    null,
                    "Cleaned up $deletedCount audit logs older than $days days"
                );
                
                $_SESSION['success'] = "Successfully deleted $deletedCount old audit logs (older than $days days).";
            }
            
            header("Location: index.php?controller=audit&action=index");
            exit();
        }

        // GET request - show confirmation form
        $oldestLog = $this->getOldestLogDate();
        $logCount = $this->audit->getCount();
        
        include __DIR__ . '/../views/audit/cleanup.php';
    }

    /**
     * Get suspicious activity report (Admin only)
     */
    public function suspiciousActivity() {
        $this->auth->requireRole('admin');

        $hours = $_GET['hours'] ?? 24;
        
        // Get all users
        $users = $this->db->select('users', 'user_id, username, full_name', 'is_active = 1');
        
        $suspiciousUsers = [];
        foreach ($users as $user) {
            if ($this->audit->hasSuspiciousActivity($user['user_id'], $hours)) {
                $suspiciousUsers[] = $user;
            }
        }
        
        // Get high-volume activity (many deletes in short period)
        $highVolumeActivity = $this->getHighVolumeActivity($hours);
        
        include __DIR__ . '/../views/audit/suspicious_activity.php';
    }

    /**
     * Get dashboard statistics for audit (AJAX)
     */
    public function apiGetStats() {
        $this->auth->requireRole('admin');

        $days = $_GET['days'] ?? 30;
        
        $stats = [
            'total_logs' => $this->audit->getCount(),
            'today_logs' => $this->getTodayLogCount(),
            'active_users' => $this->getActiveUsersCount($days),
            'top_actions' => $this->getTopActions($days),
            'daily_trend' => $this->audit->getDailyActivitySummary($days)
        ];

        header('Content-Type: application/json');
        echo json_encode($stats);
        exit();
    }

    /**
     * Get logs for a specific user (AJAX)
     */
    public function apiGetUserLogs() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $limit = $_GET['limit'] ?? 50;

        if (!$userId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'User ID is required']);
            exit();
        }

        $logs = $this->audit->getByUser($userId, $limit);

        header('Content-Type: application/json');
        echo json_encode($logs);
        exit();
    }

    /**
     * Get logs for a specific action type (AJAX)
     */
    public function apiGetActionLogs() {
        $this->auth->requireRole('admin');

        $actionId = $_GET['action_id'] ?? 0;
        $limit = $_GET['limit'] ?? 50;

        if (!$actionId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Action ID is required']);
            exit();
        }

        $logs = $this->audit->getByAction($actionId, $limit);

        header('Content-Type: application/json');
        echo json_encode($logs);
        exit();
    }

    /**
     * Get logs for a specific table (AJAX)
     */
    public function apiGetTableLogs() {
        $this->auth->requireRole('admin');

        $tableName = $_GET['table_name'] ?? '';
        $limit = $_GET['limit'] ?? 50;

        if (!$tableName) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Table name is required']);
            exit();
        }

        $logs = $this->audit->getByTable($tableName, $limit);

        header('Content-Type: application/json');
        echo json_encode($logs);
        exit();
    }

    /**
     * Get audit trail for a specific record (AJAX)
     */
    public function apiGetRecordTrail() {
        $this->auth->requireRole('admin');

        $tableName = $_GET['table'] ?? '';
        $recordId = $_GET['record_id'] ?? 0;

        if (!$tableName || !$recordId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Table name and record ID are required']);
            exit();
        }

        $trail = $this->audit->getRecordAuditTrail($tableName, $recordId);

        header('Content-Type: application/json');
        echo json_encode($trail);
        exit();
    }

    /**
     * Get action types for dropdown (AJAX)
     */
    public function apiGetActionTypes() {
        $this->auth->requireRole('admin');

        $actionTypes = $this->audit->getActionTypes();

        header('Content-Type: application/json');
        echo json_encode($actionTypes);
        exit();
    }

    /**
     * Get oldest log date (helper)
     */
    private function getOldestLogDate() {
        $sql = "SELECT MIN(timestamp) as oldest_date FROM audit_logs";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['oldest_date'];
    }

    /**
     * Get today's log count (helper)
     */
    private function getTodayLogCount() {
        $sql = "SELECT COUNT(*) as count FROM audit_logs WHERE DATE(timestamp) = CURDATE()";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute();
        return $stmt->fetch()['count'];
    }

    /**
     * Get active users count in last N days (helper)
     */
    private function getActiveUsersCount($days = 30) {
        $sql = "SELECT COUNT(DISTINCT user_id) as count FROM audit_logs 
                WHERE timestamp >= DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':days' => $days]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get top actions in last N days (helper)
     */
    private function getTopActions($days = 30) {
        $sql = "SELECT ac.action_name, COUNT(*) as count
                FROM audit_logs a
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE a.timestamp >= DATE_SUB(NOW(), INTERVAL :days DAY)
                GROUP BY ac.audit_action_id
                ORDER BY count DESC
                LIMIT 5";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':days' => $days]);
        return $stmt->fetchAll();
    }

    /**
     * Get high volume activity (many deletes/updates) (helper)
     */
    private function getHighVolumeActivity($hours = 24) {
        $sql = "SELECT u.username, u.full_name, a.audit_action_id, ac.action_name, 
                       COUNT(*) as action_count, MIN(a.timestamp) as first_action, 
                       MAX(a.timestamp) as last_action
                FROM audit_logs a
                JOIN users u ON a.user_id = u.user_id
                JOIN audit_actions ac ON a.audit_action_id = ac.audit_action_id
                WHERE a.timestamp >= DATE_SUB(NOW(), INTERVAL :hours HOUR)
                AND a.audit_action_id IN (4, 5) -- UPDATE or DELETE
                GROUP BY u.user_id, a.audit_action_id
                HAVING action_count > 20
                ORDER BY action_count DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':hours' => $hours]);
        return $stmt->fetchAll();
    }

    /**
     * Export logs to CSV (helper)
     */
    private function exportToCSV($logs) {
        $output = fopen('php://temp', 'w');
        
        // Add UTF-8 BOM for Excel compatibility
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Add report header
        fputcsv($output, ['AUDIT LOG REPORT']);
        fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
        fputcsv($output, ['Generated By:', $_SESSION['full_name']]);
        fputcsv($output, []);
        
        // Add column headers
        fputcsv($output, ['Log ID', 'Timestamp', 'User', 'Action', 'Table', 'Record ID', 'Changes', 'IP Address']);
        
        // Add data rows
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
        
        // Add summary
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Records Exported', count($logs)]);
        
        rewind($output);
        return stream_get_contents($output);
    }
}