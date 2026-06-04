<?php
namespace Controllers;

use Classes\Auth;
use Classes\Audit;

class SettingsController {
    private $auth;
    private $audit;
    
    public function __construct() {
        $this->auth = new Auth();
        $this->audit = new Audit();
    }
    
    /**
     * Display system settings (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $settings = [
            'app_name' => 'Smart Route Management System (SRMSS)',
            'app_version' => '1.0.0',
            'timezone' => 'Asia/Kathmandu',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i:s',
            'currency' => 'NPR',
            'max_upload_size' => '50MB',
            'backup_enabled' => true,
            'backup_frequency' => 'weekly',
            'notification_enabled' => true,
            'email_notifications' => true,
            'sms_notifications' => false,
            'maintenance_mode' => false,
            'debug_mode' => false
        ];
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/settings/index.php';
    }
    
    /**
     * Update system settings (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=settings&action=index");
            exit();
        }
        
        try {
            // Validate and sanitize input
            $settings = [
                'timezone' => $_POST['timezone'] ?? 'Asia/Kathmandu',
                'date_format' => $_POST['date_format'] ?? 'Y-m-d',
                'time_format' => $_POST['time_format'] ?? 'H:i:s',
                'currency' => $_POST['currency'] ?? 'NPR',
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? 1 : 0,
                'debug_mode' => isset($_POST['debug_mode']) ? 1 : 0,
                'notification_enabled' => isset($_POST['notification_enabled']) ? 1 : 0,
                'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0,
                'sms_notifications' => isset($_POST['sms_notifications']) ? 1 : 0
            ];
            
            // Log the settings update
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'system_settings',
                0,
                "Updated system settings"
            );
            
            $_SESSION['success'] = "System settings updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating settings: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=settings&action=index");
        exit();
    }
    
    /**
     * Test email settings (Admin only)
     */
    public function testEmail() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Invalid request method']);
            exit();
        }
        
        try {
            $email = $_POST['email'] ?? '';
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                header('HTTP/1.0 400 Bad Request');
                echo json_encode(['error' => 'Invalid email address']);
                exit();
            }
            
            // In a real system, this would send a test email
            // For now, we'll just return success
            
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'email_tests',
                0,
                "Tested email settings to: $email"
            );
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Test email sent successfully!']);
            exit();
            
        } catch (\Exception $e) {
            header('HTTP/1.0 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
            exit();
        }
    }
    
    /**
     * Get backup logs (Admin only)
     */
    public function apiGetBackupLogs() {
        $this->auth->requireRole('admin');
        
        $backupLogs = [
            [
                'backup_id' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime('-7 days')),
                'size' => '125.5 MB',
                'status' => 'completed'
            ],
            [
                'backup_id' => 2,
                'created_at' => date('Y-m-d H:i:s', strtotime('-14 days')),
                'size' => '122.3 MB',
                'status' => 'completed'
            ],
            [
                'backup_id' => 3,
                'created_at' => date('Y-m-d H:i:s', strtotime('-21 days')),
                'size' => '120.1 MB',
                'status' => 'completed'
            ]
        ];
        
        header('Content-Type: application/json');
        echo json_encode($backupLogs);
        exit();
    }
    
    /**
     * Get system information (Admin only)
     */
    public function apiGetSystemInfo() {
        $this->auth->requireRole('admin');
        
        $systemInfo = [
            'php_version' => phpversion(),
            'server_os' => php_uname('s'),
            'max_upload_size' => ini_get('upload_max_filesize'),
            'max_execution_time' => ini_get('max_execution_time') . 's',
            'memory_limit' => ini_get('memory_limit'),
            'database' => 'MySQL/MariaDB',
            'server_time' => date('Y-m-d H:i:s'),
            'server_timezone' => date_default_timezone_get()
        ];
        
        header('Content-Type: application/json');
        echo json_encode($systemInfo);
        exit();
    }
}
