<?php
namespace Controllers;

use Classes\User;
use Classes\Auth;
use Classes\Audit;
use Classes\Depot;
use Classes\Validation;
use Config\Database;

class UserController {
    private $user;
    private $auth;
    private $audit;
    private $db;
    private $depot;

    public function __construct() {
        $this->user = new User();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
        $this->depot = new Depot();
    }

    /**
     * List all users (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        // Get users with role names - FIXED: Added JOIN to get role_name
        $sql = "SELECT u.*, r.role_name 
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id 
                ORDER BY u.user_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll();
        
        // Get depot assignments for each user
        foreach ($users as &$user) {
            $sql = "SELECT d.depot_name, d.depot_id 
                    FROM user_depot_assignments uda
                    JOIN depots d ON uda.depot_id = d.depot_id
                    WHERE uda.user_id = :user_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':user_id' => $user['user_id']]);
            $depot = $stmt->fetch();
            $user['depot_name'] = $depot ? $depot['depot_name'] : null;
        }
        
        // Count admin accounts (to prevent deleting last admin)
        $adminCount = $this->getActiveAdminCount();
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        // Check for password reset message
        $resetPassword = $_SESSION['reset_password'] ?? null;
        $resetUser = $_SESSION['reset_user'] ?? null;
        unset($_SESSION['reset_password'], $_SESSION['reset_user']);
        
        include __DIR__ . '/../views/users/index.php';
    }

    /**
     * Show create user form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');
        
        // Get allowed roles for admin (admin and supervisor only)
        $allowedRoles = $this->db->select('user_roles', 'role_id, role_name', "role_name IN ('admin', 'supervisor')");
        $depots = $this->db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/users/create.php';
    }

    /**
     * Store new user (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validate($_POST, [
            'username' => ['required', 'username'],
            'password' => ['required', 'min_length' => 6],
            'full_name' => ['required', 'max_length' => 100],
            'email' => ['required', 'email'],
            'role_id' => ['required', 'integer', 'positive']
        ]);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=user&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Check if username already exists
        $existingUser = $this->db->selectOne('users', 'user_id', 'username = :username', [':username' => $data['username']]);
        if ($existingUser) {
            $_SESSION['error'] = "Username already exists!";
            header("Location: index.php?controller=user&action=create");
            exit();
        }
        
        // Check if email already exists
        $existingEmail = $this->db->selectOne('users', 'user_id', 'email = :email', [':email' => $data['email']]);
        if ($existingEmail) {
            $_SESSION['error'] = "Email already exists!";
            header("Location: index.php?controller=user&action=create");
            exit();
        }
        
        // Prepare user data
        $userData = [
            'username' => $data['username'],
            'password' => $data['password'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'contact_number' => $data['contact_number'] ?? null,
            'role_id' => $data['role_id'],
            'is_active' => 1,
            'theme_preference' => 'light'
        ];
        
        try {
            $userId = $this->user->create($userData);
            
            // Assign to depot if supervisor (role_id = 2)
            if ($data['role_id'] == 2 && !empty($_POST['depot_id'])) {
                $this->depot->assignUser($_POST['depot_id'], $userId, $_SESSION['user_id']);
            }
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'users',
                $userId,
                "Created new user: {$data['username']} (Role ID: {$data['role_id']})"
            );
            
            $_SESSION['success'] = "User created successfully!";
            header("Location: index.php?controller=user&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating user: " . $e->getMessage();
            header("Location: index.php?controller=user&action=create");
            exit();
        }
    }

    /**
     * Show edit user form (Admin only)
     */
    public function edit() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Get user's depot assignment
        $sql = "SELECT depot_id FROM user_depot_assignments WHERE user_id = :user_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $id]);
        $depotAssign = $stmt->fetch();
        $userDepotId = $depotAssign ? $depotAssign['depot_id'] : null;
        
        // Get user's role name
        $role = $this->db->selectOne('user_roles', 'role_name', 'role_id = :id', [':id' => $user['role_id']]);
        $user['role_name'] = $role ? $role['role_name'] : null;
        
        // Get all roles and depots
        $roles = $this->db->select('user_roles', '*', '1=1 ORDER BY role_id');
        $depots = $this->db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/users/edit.php';
    }

    /**
     * Update user (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        $id = $_POST['user_id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validate($_POST, [
            'full_name' => ['required', 'max_length' => 100],
            'role_id' => ['required', 'integer', 'positive']
        ]);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=user&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare update data (email and username are NOT updated)
        $updateData = [
            'full_name' => $data['full_name'],
            'contact_number' => $data['contact_number'] ?? null,
            'role_id' => $data['role_id'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        try {
            $this->user->update($id, $updateData);
            
            // Update depot assignment for supervisor (role_id = 2)
            if ($data['role_id'] == 2) {
                // Remove existing assignment
                $this->db->delete('user_depot_assignments', 'user_id = :user_id', [':user_id' => $id]);
                // Add new assignment if depot selected
                if (!empty($_POST['depot_id'])) {
                    $this->depot->assignUser($_POST['depot_id'], $id, $_SESSION['user_id']);
                }
            } else {
                // Remove depot assignment for non-supervisors
                $this->db->delete('user_depot_assignments', 'user_id = :user_id', [':user_id' => $id]);
            }
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Updated user ID: $id"
            );
            
            $_SESSION['success'] = "User updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating user: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * View user details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Get user's role name
        $role = $this->db->selectOne('user_roles', 'role_name', 'role_id = :id', [':id' => $user['role_id']]);
        $user['role_name'] = $role ? $role['role_name'] : null;
        
        // Get user's depot assignment
        $sql = "SELECT d.depot_name, d.depot_id 
                FROM user_depot_assignments uda
                JOIN depots d ON uda.depot_id = d.depot_id
                WHERE uda.user_id = :user_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $id]);
        $depot = $stmt->fetch();
        $user['depot_name'] = $depot ? $depot['depot_name'] : null;
        
        // If user is a driver, get driver details
        $driverDetails = null;
        if ($user['role_name'] == 'driver') {
            $driverDetails = $this->db->selectOne('drivers', '*', 'driver_id = :id', [':id' => $id]);
            if ($driverDetails) {
                $status = $this->db->selectOne('driver_status', 'status_name', 'driver_status_id = :id', [':id' => $driverDetails['driver_status_id']]);
                $driverDetails['driver_status'] = $status ? $status['status_name'] : null;
            }
        }
        
        // Get driver's upcoming schedules
        $schedules = [];
        if ($user['role_name'] == 'driver') {
            $sql = "SELECT s.*, r.route_name, r.start_point, r.end_point, b.registration_number
                    FROM schedules s
                    JOIN routes r ON s.route_id = r.route_id
                    JOIN buses b ON s.bus_id = b.bus_id
                    WHERE s.driver_id = :driver_id AND s.schedule_date >= CURDATE()
                    ORDER BY s.schedule_date, s.departure_time
                    LIMIT 10";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':driver_id' => $id]);
            $schedules = $stmt->fetchAll();
        }
        
        // Get driver's trip history
        $trips = [];
        if ($user['role_name'] == 'driver') {
            $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                           r.route_name, r.start_point, r.end_point,
                           b.registration_number, ts.status_name as trip_status
                    FROM trips t
                    JOIN schedules s ON t.schedule_id = s.schedule_id
                    JOIN routes r ON s.route_id = r.route_id
                    JOIN buses b ON s.bus_id = b.bus_id
                    JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                    WHERE s.driver_id = :driver_id
                    ORDER BY s.schedule_date DESC
                    LIMIT 20";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':driver_id' => $id]);
            $trips = $stmt->fetchAll();
        }
        
        // Count admin accounts (to prevent deleting last admin)
        $adminCount = $this->getActiveAdminCount();
        
        include __DIR__ . '/../views/users/view.php';
    }

    /**
     * Soft delete user (deactivate) (Admin only)
     */
    public function softDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Get user's role name
        $role = $this->db->selectOne('user_roles', 'role_name', 'role_id = :id', [':id' => $user['role_id']]);
        $roleName = $role ? $role['role_name'] : null;
        
        // Prevent deactivating the last admin
        if ($roleName == 'admin') {
            $adminCount = $this->getActiveAdminCount();
            if ($adminCount <= 1) {
                $_SESSION['error'] = "Cannot deactivate the last active admin account!";
                header("Location: index.php?controller=user&action=index");
                exit();
            }
        }
        
        try {
            $this->user->delete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'users',
                $id,
                "Deactivated user: {$user['username']}"
            );
            
            $_SESSION['success'] = "User deactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deactivating user: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * Reactivate user (Admin only)
     */
    public function reactivate() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        try {
            $this->user->update($id, ['is_active' => 1]);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Reactivated user: {$user['username']}"
            );
            
            $_SESSION['success'] = "User reactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error reactivating user: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * Hard delete user (permanent) (Admin only)
     */
    public function hardDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Get user's role name
        $role = $this->db->selectOne('user_roles', 'role_name', 'role_id = :id', [':id' => $user['role_id']]);
        $roleName = $role ? $role['role_name'] : null;
        
        // Prevent deleting the last admin
        if ($roleName == 'admin') {
            $adminCount = $this->getActiveAdminCount();
            if ($adminCount <= 1 && $user['is_active'] == 1) {
                $_SESSION['error'] = "Cannot delete the last active admin account!";
                header("Location: index.php?controller=user&action=index");
                exit();
            }
        }
        
        try {
            // Start transaction
            $this->db->beginTransaction();
            
            // Delete from user_depot_assignments
            $this->db->delete('user_depot_assignments', 'user_id = :user_id', [':user_id' => $id]);
            
            // If user is a driver, delete from drivers table
            if ($roleName == 'driver') {
                $this->db->delete('drivers', 'driver_id = :id', [':id' => $id]);
            }
            
            // Hard delete from users
            $this->user->hardDelete($id);
            
            // Commit transaction
            $this->db->commit();
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'users',
                $id,
                "Permanently deleted user: {$user['username']}"
            );
            
            $_SESSION['success'] = "User permanently deleted successfully!";
            
        } catch (\Exception $e) {
            $this->db->rollback();
            $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * Show reset password form (Admin only)
     */
    public function resetPasswordForm() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Get user's role name
        $role = $this->db->selectOne('user_roles', 'role_name', 'role_id = :id', [':id' => $user['role_id']]);
        $user['role_name'] = $role ? $role['role_name'] : null;
        
        $error = null;
        
        include __DIR__ . '/../views/users/reset_password_form.php';
    }

    /**
     * Reset user password (Admin only)
     */
    public function resetPassword() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        $id = $_POST['user_id'] ?? 0;
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Validate password
        if (empty($newPassword)) {
            $_SESSION['error'] = "Password cannot be empty!";
            header("Location: index.php?controller=user&action=resetPasswordForm&id=$id");
            exit();
        }
        
        if (strlen($newPassword) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters!";
            header("Location: index.php?controller=user&action=resetPasswordForm&id=$id");
            exit();
        }
        
        if ($newPassword !== $confirmPassword) {
            $_SESSION['error'] = "Passwords do not match!";
            header("Location: index.php?controller=user&action=resetPasswordForm&id=$id");
            exit();
        }
        
        try {
            $this->user->resetPassword($id, $newPassword);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Reset password for user: {$user['username']}"
            );
            
            $_SESSION['success'] = "Password reset successfully for {$user['username']}!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error resetting password: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * Generate random password and reset (Admin only)
     */
    public function generateRandomPassword() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $user = $this->user->getById($id);
        
        if (!$user) {
            $_SESSION['error'] = "User not found!";
            header("Location: index.php?controller=user&action=index");
            exit();
        }
        
        // Generate random 10-character password
        $newPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
        
        try {
            $this->user->resetPassword($id, $newPassword);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Generated random password for user: {$user['username']}"
            );
            
            // Store new password in session to display
            $_SESSION['reset_password'] = $newPassword;
            $_SESSION['reset_user'] = $user['username'];
            
            $_SESSION['success'] = "Password reset successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error resetting password: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=index");
        exit();
    }

    /**
     * Get active admin count
     */
    private function getActiveAdminCount() {
        $sql = "SELECT COUNT(*) as count 
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id 
                WHERE r.role_name = 'admin' AND u.is_active = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute();
        return $stmt->fetch()['count'];
    }

    // ==================== SUPERVISOR METHODS ====================

    /**
     * Supervisor user list (staff and drivers only)
     */
    public function supervisorIndex() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=dashboard&action=supervisor");
            exit();
        }
        
        // Get only staff and driver users from this depot with role names
        $sql = "SELECT u.*, r.role_name, d.depot_name
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id
                JOIN user_depot_assignments uda ON u.user_id = uda.user_id
                JOIN depots d ON uda.depot_id = d.depot_id
                WHERE r.role_name IN ('staff', 'driver') AND uda.depot_id = :depot_id
                ORDER BY u.user_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':depot_id' => $depotId]);
        $users = $stmt->fetchAll();
        
        // Get depot name
        $depot = $this->depot->getById($depotId);
        $depotName = $depot ? $depot['depot_name'] : 'Unknown';
        
        $success = $_SESSION['update_success'] ?? $_SESSION['create_success'] ?? null;
        unset($_SESSION['update_success'], $_SESSION['create_success']);
        
        include __DIR__ . '/../views/users/supervisor_index.php';
    }

    /**
     * Supervisor create user (staff/driver only)
     */
    public function supervisorCreate() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=dashboard&action=supervisor");
            exit();
        }
        
        // Allowed roles for supervisor (staff and driver)
        $allowedRoles = $this->db->select('user_roles', 'role_id, role_name', "role_name IN ('staff', 'driver')");
        
        $error = null;
        
        include __DIR__ . '/../views/users/supervisor_create.php';
    }

    /**
     * Supervisor store user
     */
    public function supervisorStore() {
        $this->auth->requireRole('supervisor');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // Get supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // Validate data
        $validation = Validation::validate($_POST, [
            'username' => ['required', 'username'],
            'password' => ['required', 'min_length' => 6],
            'full_name' => ['required', 'max_length' => 100],
            'email' => ['required', 'email'],
            'role_id' => ['required', 'integer', 'positive']
        ]);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=user&action=supervisorCreate");
            exit();
        }
        
        $data = $validation['data'];
        
        // Check if username already exists
        $existingUser = $this->db->selectOne('users', 'user_id', 'username = :username', [':username' => $data['username']]);
        if ($existingUser) {
            $_SESSION['error'] = "Username already exists!";
            header("Location: index.php?controller=user&action=supervisorCreate");
            exit();
        }
        
        // Check if email already exists
        $existingEmail = $this->db->selectOne('users', 'user_id', 'email = :email', [':email' => $data['email']]);
        if ($existingEmail) {
            $_SESSION['error'] = "Email already exists!";
            header("Location: index.php?controller=user&action=supervisorCreate");
            exit();
        }
        
        // Prepare user data
        $userData = [
            'username' => $data['username'],
            'password' => $data['password'],
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'contact_number' => $data['contact_number'] ?? null,
            'role_id' => $data['role_id'],
            'is_active' => 1,
            'theme_preference' => 'light'
        ];
        
        try {
            $userId = $this->user->create($userData);
            
            // Assign user to supervisor's depot
            $this->depot->assignUser($depotId, $userId, $_SESSION['user_id']);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'users',
                $userId,
                "Created new user: {$data['username']} for depot ID: $depotId"
            );
            
            $_SESSION['create_success'] = "User created successfully! Username: {$data['username']}";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating user: " . $e->getMessage();
            header("Location: index.php?controller=user&action=supervisorCreate");
            exit();
        }
    }

    /**
     * Supervisor edit user
     */
    public function supervisorEdit() {
        $this->auth->requireRole('supervisor');
        
        $id = $_GET['id'] ?? 0;
        
        // Get user details and verify it belongs to supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        $sql = "SELECT u.*, r.role_name, uda.depot_id 
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id 
                JOIN user_depot_assignments uda ON u.user_id = uda.user_id 
                WHERE u.user_id = :user_id AND uda.depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $id, ':depot_id' => $depotId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $_SESSION['error'] = "User not found or not in your depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // Only staff and driver can be edited by supervisor
        if (!in_array($user['role_name'], ['staff', 'driver'])) {
            $_SESSION['error'] = "You can only edit staff and driver accounts!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        $error = null;
        
        include __DIR__ . '/../views/users/supervisor_edit.php';
    }

    /**
     * Supervisor update user
     */
    public function supervisorUpdate() {
        $this->auth->requireRole('supervisor');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        $id = $_POST['user_id'] ?? 0;
        
        // Verify user belongs to supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        $sql = "SELECT u.*, r.role_name 
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id 
                JOIN user_depot_assignments uda ON u.user_id = uda.user_id 
                WHERE u.user_id = :user_id AND uda.depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $id, ':depot_id' => $depotId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $_SESSION['error'] = "User not found or not in your depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // Validate data
        $validation = Validation::validate($_POST, [
            'full_name' => ['required', 'max_length' => 100]
        ]);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=user&action=supervisorEdit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare update data (supervisor cannot change role, email, or username)
        $updateData = [
            'full_name' => $data['full_name'],
            'contact_number' => $data['contact_number'] ?? null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        try {
            $this->user->update($id, $updateData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'users',
                $id,
                "Updated user ID: $id"
            );
            
            $_SESSION['update_success'] = "User updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating user: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=user&action=supervisorIndex");
        exit();
    }

    /**
     * Supervisor view user
     */
    public function supervisorView() {
        $this->auth->requireRole('supervisor');
        
        $id = $_GET['id'] ?? 0;
        
        // Get supervisor's depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // Get user details and verify depot
        $sql = "SELECT u.*, r.role_name, d.depot_name
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id
                JOIN user_depot_assignments uda ON u.user_id = uda.user_id
                JOIN depots d ON uda.depot_id = d.depot_id
                WHERE u.user_id = :user_id AND uda.depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $id, ':depot_id' => $depotId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $_SESSION['error'] = "User not found or not in your depot!";
            header("Location: index.php?controller=user&action=supervisorIndex");
            exit();
        }
        
        // If user is a driver, get driver details
        $driverDetails = null;
        if ($user['role_name'] == 'driver') {
            $driverDetails = $this->db->selectOne('drivers', '*', 'driver_id = :id', [':id' => $id]);
            if ($driverDetails) {
                $status = $this->db->selectOne('driver_status', 'status_name', 'driver_status_id = :id', [':id' => $driverDetails['driver_status_id']]);
                $driverDetails['driver_status'] = $status ? $status['status_name'] : null;
            }
        }
        
        // Get driver's schedules
        $schedules = [];
        if ($user['role_name'] == 'driver') {
            $sql = "SELECT s.*, r.route_name, r.start_point, r.end_point, b.registration_number
                    FROM schedules s
                    JOIN routes r ON s.route_id = r.route_id
                    JOIN buses b ON s.bus_id = b.bus_id
                    WHERE s.driver_id = :driver_id AND s.schedule_date >= CURDATE()
                    ORDER BY s.schedule_date, s.departure_time
                    LIMIT 10";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':driver_id' => $id]);
            $schedules = $stmt->fetchAll();
        }
        
        // Get driver's trip history
        $trips = [];
        if ($user['role_name'] == 'driver') {
            $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                           r.route_name, b.registration_number, ts.status_name as trip_status
                    FROM trips t
                    JOIN schedules s ON t.schedule_id = s.schedule_id
                    JOIN routes r ON s.route_id = r.route_id
                    JOIN buses b ON s.bus_id = b.bus_id
                    JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                    WHERE s.driver_id = :driver_id
                    ORDER BY s.schedule_date DESC
                    LIMIT 20";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':driver_id' => $id]);
            $trips = $stmt->fetchAll();
        }
        
        include __DIR__ . '/../views/users/supervisor_view.php';
    }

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