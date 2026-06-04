<?php
namespace Controllers;

use Classes\Driver;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class DriverController {
    private $driver;
    private $auth;
    private $audit;
    private $db;

    public function __construct() {
        $this->driver = new Driver();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }

    /**
     * List all drivers (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $depotFilter = $_GET['depot'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        
        $filters = [];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($statusFilter) $filters['status_id'] = $statusFilter;
        
        $drivers = $this->driver->getAll($filters);
        
        // Get filter data for dropdowns
        $depots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");
        $statuses = $this->db->select('driver_status', '*', '1=1');
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        
        // Check for password reset message
        $resetPassword = $_SESSION['reset_password'] ?? null;
        $resetUsername = $_SESSION['reset_username'] ?? null;
        $resetDriverName = $_SESSION['reset_driver_name'] ?? null;
        
        unset($_SESSION['success'], $_SESSION['error'], $_SESSION['reset_password'], $_SESSION['reset_username'], $_SESSION['reset_driver_name']);
        
        include __DIR__ . '/../views/drivers/index.php';
    }

    /**
     * Show create driver form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');
        
        $db = Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active' ORDER BY depot_name");
        $statuses = $db->select('driver_status', '*', '1=1');
        
        $error = null;
        
        include __DIR__ . '/../views/drivers/create.php';
    }

    /**
     * Store new driver (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validateDriver($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=driver&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        try {
            $driverId = $this->driver->create($data);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'drivers',
                $driverId,
                "Created new driver: {$data['driver_name']} (License: {$data['license_number']})"
            );
            
            $_SESSION['success'] = "Driver created successfully!";
            header("Location: index.php?controller=driver&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating driver: " . $e->getMessage();
            header("Location: index.php?controller=driver&action=create");
            exit();
        }
    }

    /**
     * Show edit driver form (Admin only)
     */
    public function edit() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        $db = Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active' ORDER BY depot_name");
        $statuses = $db->select('driver_status', '*', '1=1');
        
        $error = null;
        
        include __DIR__ . '/../views/drivers/edit.php';
    }

    /**
     * Update driver (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        $id = $_POST['driver_id'] ?? 0;
        
        // Validate data
        $validation = Validation::validateDriver($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=driver&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        try {
            $result = $this->driver->update($id, $data);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'drivers',
                $id,
                "Updated driver: {$data['driver_name']}"
            );
            
            $_SESSION['success'] = "Driver updated successfully!";
            header("Location: index.php?controller=driver&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating driver: " . $e->getMessage();
            header("Location: index.php?controller=driver&action=edit&id=$id");
            exit();
        }
    }

    /**
     * View driver details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        // Get upcoming schedules
        $upcomingSchedules = $this->driver->getUpcomingSchedules($id);
        
        // Get trip history
        $tripHistory = $this->driver->getTripHistory($id, 20);
        
        include __DIR__ . '/../views/drivers/view.php';
    }

    /**
     * Delete driver (permanent) - Admin only
     */
    public function delete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        try {
            $this->driver->delete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'drivers',
                $id,
                "Permanently deleted driver: {$driver['driver_name']}"
            );
            
            $_SESSION['success'] = "Driver deleted successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting driver: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=index");
        exit();
    }

    /**
     * Soft delete driver (deactivate) - Admin only
     */
    public function softDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        try {
            $this->driver->softDelete($id);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'drivers',
                $id,
                "Deactivated driver: {$driver['driver_name']}"
            );
            
            $_SESSION['success'] = "Driver deactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deactivating driver: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=index");
        exit();
    }

    /**
     * Reactivate driver - Admin only
     */
    public function reactivate() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        try {
            $this->driver->reactivate($id);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'drivers',
                $id,
                "Reactivated driver: {$driver['driver_name']}"
            );
            
            $_SESSION['success'] = "Driver reactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error reactivating driver: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=index");
        exit();
    }

    /**
     * Show reset password form (Admin only)
     */
    public function resetPasswordForm() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        $error = null;
        
        include __DIR__ . '/../views/drivers/reset_password_form.php';
    }

    /**
     * Reset driver password (Admin only) - Manual entry
     */
    public function resetPassword() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        $id = $_POST['driver_id'] ?? 0;
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        // Validate password
        if (empty($newPassword)) {
            $_SESSION['error'] = "Password cannot be empty!";
            header("Location: index.php?controller=driver&action=resetPasswordForm&id=$id");
            exit();
        }
        
        if (strlen($newPassword) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters!";
            header("Location: index.php?controller=driver&action=resetPasswordForm&id=$id");
            exit();
        }
        
        if ($newPassword !== $confirmPassword) {
            $_SESSION['error'] = "Passwords do not match!";
            header("Location: index.php?controller=driver&action=resetPasswordForm&id=$id");
            exit();
        }
        
        try {
            $user = new \Classes\User();
            $user->resetPassword($id, $newPassword);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Reset password for driver: {$driver['driver_name']}"
            );
            
            $_SESSION['success'] = "Password reset successfully for {$driver['driver_name']}!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error resetting password: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=index");
        exit();
    }

    /**
     * Generate random password and reset (Admin only)
     */
    public function generateRandomPassword() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=index");
            exit();
        }
        
        // Generate random 10-character password
        $newPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
        
        try {
            $user = new \Classes\User();
            $user->resetPassword($id, $newPassword);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Generated random password for driver: {$driver['driver_name']}"
            );
            
            // Store new password in session to display
            $_SESSION['reset_password'] = $newPassword;
            $_SESSION['reset_username'] = $driver['username'];
            $_SESSION['reset_driver_name'] = $driver['driver_name'];
            
            $_SESSION['success'] = "Random password generated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error resetting password: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=index");
        exit();
    }

    // ==================== SUPERVISOR METHODS ====================

    /**
     * List drivers for supervisor (own depot only)
     */
    public function supervisorIndex() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's assigned depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=dashboard&action=supervisor");
            exit();
        }
        
        $drivers = $this->driver->getAll(['depot_id' => $depotId]);
        
        // Get depot name
        $depot = $this->db->selectOne('depots', 'depot_name', "depot_id = :id", [':id' => $depotId]);
        $depotName = $depot ? $depot['depot_name'] : 'Unknown';
        
        $success = $_SESSION['success'] ?? null;
        unset($_SESSION['success']);
        
        include __DIR__ . '/../views/drivers/supervisor_index.php';
    }

    /**
     * Show create driver form for supervisor
     */
    public function supervisorCreate() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's assigned depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=dashboard&action=supervisor");
            exit();
        }
        
        // Get depot name
        $depot = $this->db->selectOne('depots', 'depot_name', "depot_id = :id", [':id' => $depotId]);
        $depotName = $depot ? $depot['depot_name'] : 'Unknown';
        
        $statuses = $this->db->select('driver_status', '*', '1=1');
        
        $error = null;
        
        include __DIR__ . '/../views/drivers/supervisor_create.php';
    }

    /**
     * Store new driver for supervisor
     */
    public function supervisorStore() {
        $this->auth->requireRole('supervisor');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Get supervisor's assigned depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Add depot_id to data
        $_POST['depot_id'] = $depotId;
        
        // Validate data
        $validation = Validation::validateDriver($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=driver&action=supervisorCreate");
            exit();
        }
        
        $data = $validation['data'];
        
        try {
            $driverId = $this->driver->create($data);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'drivers',
                $driverId,
                "Created new driver: {$data['driver_name']} for depot ID: $depotId"
            );
            
            $_SESSION['success'] = "Driver created successfully!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating driver: " . $e->getMessage();
            header("Location: index.php?controller=driver&action=supervisorCreate");
            exit();
        }
    }

    /**
     * Show edit driver form for supervisor
     */
    public function supervisorEdit() {
        $this->auth->requireRole('supervisor');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Verify driver belongs to supervisor's depot
        $supervisorDepotId = $this->getSupervisorDepotId();
        
        if ($driver['depot_id'] != $supervisorDepotId) {
            $_SESSION['error'] = "You don't have permission to edit this driver!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        $statuses = $this->db->select('driver_status', '*', '1=1');
        
        $error = null;
        
        include __DIR__ . '/../views/drivers/supervisor_edit.php';
    }

    /**
     * Update driver for supervisor
     */
    public function supervisorUpdate() {
        $this->auth->requireRole('supervisor');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        $id = $_POST['driver_id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Verify driver belongs to supervisor's depot
        $supervisorDepotId = $this->getSupervisorDepotId();
        
        if ($driver['depot_id'] != $supervisorDepotId) {
            $_SESSION['error'] = "You don't have permission to edit this driver!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Prepare update data (supervisor cannot change depot)
        $data = [
            'driver_name' => $_POST['driver_name'],
            'license_number' => $_POST['license_number'],
            'license_expiry_date' => $_POST['license_expiry_date'],
            'contact_number' => $_POST['contact_number'],
            'address' => $_POST['address'] ?? '',
            'driver_status_id' => $_POST['driver_status_id'],
            'depot_id' => $driver['depot_id'], // Keep original depot
            'working_hours' => $_POST['working_hours'] ?? 0
        ];
        
        try {
            $this->driver->update($id, $data);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'drivers',
                $id,
                "Updated driver: {$data['driver_name']}"
            );
            
            $_SESSION['success'] = "Driver updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating driver: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=driver&action=supervisorIndex");
        exit();
    }

    /**
     * View driver details for supervisor
     */
    public function supervisorView() {
        $this->auth->requireRole('supervisor');
        
        $id = $_GET['id'] ?? 0;
        $driver = $this->driver->getById($id);
        
        if (!$driver) {
            $_SESSION['error'] = "Driver not found!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Verify driver belongs to supervisor's depot
        $supervisorDepotId = $this->getSupervisorDepotId();
        
        if ($driver['depot_id'] != $supervisorDepotId) {
            $_SESSION['error'] = "You don't have permission to view this driver!";
            header("Location: index.php?controller=driver&action=supervisorIndex");
            exit();
        }
        
        // Get upcoming schedules
        $upcomingSchedules = $this->driver->getUpcomingSchedules($id);
        
        include __DIR__ . '/../views/drivers/supervisor_view.php';
    }

    // ==================== HELPER METHODS ====================

    /**
     * Get supervisor's depot ID
     */
    private function getSupervisorDepotId() {
        $sql = "SELECT depot_id FROM user_depot_assignments WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        $result = $stmt->fetch();
        return $result ? $result['depot_id'] : null;
    }
}