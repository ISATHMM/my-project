<?php
namespace Controllers;

use Classes\Auth;
use Classes\Audit;
use Classes\Depot;
use Config\Database;

class DepotAssignmentController {
    private $auth;
    private $audit;
    private $db;
    private $depot;

    public function __construct() {
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
        $this->depot = new Depot();
    }

    /**
     * List all user-depot assignments (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');

        $search = $_GET['search'] ?? '';
        $depotFilter = $_GET['depot_filter'] ?? '';

        $sql = "SELECT uda.*, u.username, u.full_name, u.email, d.depot_name, d.location,
                       admin_u.username as assigned_by_name, admin_u.full_name as assigned_by_full_name
                FROM user_depot_assignments uda
                JOIN users u ON uda.user_id = u.user_id
                JOIN depots d ON uda.depot_id = d.depot_id
                JOIN users admin_u ON uda.assigned_by = admin_u.user_id
                WHERE 1=1";
        $params = [];

        if ($search) {
            $sql .= " AND (u.username LIKE :search OR u.full_name LIKE :search OR d.depot_name LIKE :search)";
            $params[':search'] = "%{$search}%";
        }

        if ($depotFilter) {
            $sql .= " AND uda.depot_id = :depot_filter";
            $params[':depot_filter'] = $depotFilter;
        }

        $sql .= " ORDER BY uda.assigned_at DESC";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $assignments = $stmt->fetchAll();

        // Get all depots for filter dropdown
        $depots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");

        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);

        include __DIR__ . '/../views/depot_assignments/index.php';
    }

    /**
     * Show create assignment form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');

        // Get active users (all roles except maybe drivers? depends on requirement)
        $users = $this->db->select('users', '*', "is_active = 1 ORDER BY full_name");
        
        // Get active depots
        $depots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");

        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);

        include __DIR__ . '/../views/depot_assignments/create.php';
    }

    /**
     * Store new assignment (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        $userId = $_POST['user_id'] ?? 0;
        $depotId = $_POST['depot_id'] ?? 0;

        // Validation
        if (!$userId || !$depotId) {
            $_SESSION['error'] = "User and Depot are required.";
            header("Location: index.php?controller=depotAssignment&action=create");
            exit();
        }

        // Check if user exists and is active
        $user = $this->db->selectOne('users', '*', "user_id = :id AND is_active = 1", [':id' => $userId]);
        if (!$user) {
            $_SESSION['error'] = "Selected user does not exist or is inactive.";
            header("Location: index.php?controller=depotAssignment&action=create");
            exit();
        }

        // Check if depot exists and is active
        $depot = $this->db->selectOne('depots', '*', "depot_id = :id AND status = 'active'", [':id' => $depotId]);
        if (!$depot) {
            $_SESSION['error'] = "Selected depot does not exist or is inactive.";
            header("Location: index.php?controller=depotAssignment&action=create");
            exit();
        }

        // Check for duplicate assignment
        $existing = $this->db->selectOne('user_depot_assignments', '*', 
            "user_id = :user_id AND depot_id = :depot_id", 
            [':user_id' => $userId, ':depot_id' => $depotId]);
        
        if ($existing) {
            $_SESSION['error'] = "This user is already assigned to this depot.";
            header("Location: index.php?controller=depotAssignment&action=create");
            exit();
        }

        try {
            $this->depot->assignUser($depotId, $userId, $_SESSION['user_id']);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'user_depot_assignments',
                null,
                "Assigned user '{$user['username']}' to depot '{$depot['depot_name']}'"
            );

            $_SESSION['success'] = "Assignment created successfully!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();

        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating assignment: " . $e->getMessage();
            header("Location: index.php?controller=depotAssignment&action=create");
            exit();
        }
    }

    /**
     * Show edit assignment form (Admin only)
     */
    public function edit() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $depotId = $_GET['depot_id'] ?? 0;

        if (!$userId || !$depotId) {
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // Get current assignment
        $assignment = $this->db->selectOne('user_depot_assignments', '*', 
            "user_id = :user_id AND depot_id = :depot_id", 
            [':user_id' => $userId, ':depot_id' => $depotId]);

        if (!$assignment) {
            $_SESSION['error'] = "Assignment not found!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // Get user details
        $user = $this->db->selectOne('users', '*', "user_id = :id", [':id' => $userId]);
        
        // Get depot details
        $depot = $this->db->selectOne('depots', '*', "depot_id = :id", [':id' => $depotId]);

        // Get all users for reassignment
        $allUsers = $this->db->select('users', '*', "is_active = 1 ORDER BY full_name");
        
        // Get all depots for reassignment
        $allDepots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");

        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['error']);

        include __DIR__ . '/../views/depot_assignments/edit.php';
    }

    /**
     * Update assignment (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        $oldUserId = $_POST['old_user_id'] ?? 0;
        $oldDepotId = $_POST['old_depot_id'] ?? 0;
        $newUserId = $_POST['user_id'] ?? 0;
        $newDepotId = $_POST['depot_id'] ?? 0;

        // Validation
        if (!$oldUserId || !$oldDepotId || !$newUserId || !$newDepotId) {
            $_SESSION['error'] = "Invalid assignment data.";
            header("Location: index.php?controller=depotAssignment&action=edit&user_id=$oldUserId&depot_id=$oldDepotId");
            exit();
        }

        // Check if old assignment exists
        $oldAssignment = $this->db->selectOne('user_depot_assignments', '*', 
            "user_id = :user_id AND depot_id = :depot_id", 
            [':user_id' => $oldUserId, ':depot_id' => $oldDepotId]);

        if (!$oldAssignment) {
            $_SESSION['error'] = "Original assignment not found!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // If user or depot changed, check for duplicate
        if ($newUserId != $oldUserId || $newDepotId != $oldDepotId) {
            $existing = $this->db->selectOne('user_depot_assignments', '*', 
                "user_id = :user_id AND depot_id = :depot_id", 
                [':user_id' => $newUserId, ':depot_id' => $newDepotId]);
            
            if ($existing) {
                $_SESSION['error'] = "This user-depot combination already exists.";
                header("Location: index.php?controller=depotAssignment&action=edit&user_id=$oldUserId&depot_id=$oldDepotId");
                exit();
            }
        }

        // Check if new user exists and is active
        $newUser = $this->db->selectOne('users', '*', "user_id = :id AND is_active = 1", [':id' => $newUserId]);
        if (!$newUser) {
            $_SESSION['error'] = "Selected user does not exist or is inactive.";
            header("Location: index.php?controller=depotAssignment&action=edit&user_id=$oldUserId&depot_id=$oldDepotId");
            exit();
        }

        // Check if new depot exists and is active
        $newDepot = $this->db->selectOne('depots', '*', "depot_id = :id AND status = 'active'", [':id' => $newDepotId]);
        if (!$newDepot) {
            $_SESSION['error'] = "Selected depot does not exist or is inactive.";
            header("Location: index.php?controller=depotAssignment&action=edit&user_id=$oldUserId&depot_id=$oldDepotId");
            exit();
        }

        try {
            // Start transaction
            $this->db->beginTransaction();

            // Delete old assignment
            $this->depot->removeUserAssignment($oldUserId, $oldDepotId);

            // Create new assignment
            $this->depot->assignUser($newDepotId, $newUserId, $_SESSION['user_id']);

            // Commit transaction
            $this->db->commit();

            // Get old user/depot names for audit
            $oldUser = $this->db->selectOne('users', 'username', "user_id = :id", [':id' => $oldUserId]);
            $oldDepot = $this->db->selectOne('depots', 'depot_name', "depot_id = :id", [':id' => $oldDepotId]);

            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'user_depot_assignments',
                null,
                "Updated assignment: User '{$oldUser['username']}' from depot '{$oldDepot['depot_name']}' to User '{$newUser['username']}' at depot '{$newDepot['depot_name']}'"
            );

            $_SESSION['success'] = "Assignment updated successfully!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();

        } catch (\Exception $e) {
            $this->db->rollback();
            $_SESSION['error'] = "Error updating assignment: " . $e->getMessage();
            header("Location: index.php?controller=depotAssignment&action=edit&user_id=$oldUserId&depot_id=$oldDepotId");
            exit();
        }
    }

    /**
     * Delete assignment (Admin only)
     */
    public function delete() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $depotId = $_GET['depot_id'] ?? 0;

        if (!$userId || !$depotId) {
            $_SESSION['error'] = "Invalid assignment data.";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // Check if assignment exists
        $assignment = $this->db->selectOne('user_depot_assignments', '*', 
            "user_id = :user_id AND depot_id = :depot_id", 
            [':user_id' => $userId, ':depot_id' => $depotId]);

        if (!$assignment) {
            $_SESSION['error'] = "Assignment not found!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // Get user and depot details for audit
        $user = $this->db->selectOne('users', 'username', "user_id = :id", [':id' => $userId]);
        $depot = $this->db->selectOne('depots', 'depot_name', "depot_id = :id", [':id' => $depotId]);

        try {
            $this->depot->removeUserAssignment($userId, $depotId);

            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'user_depot_assignments',
                null,
                "Deleted assignment: User '{$user['username']}' from depot '{$depot['depot_name']}'"
            );

            $_SESSION['success'] = "Assignment deleted successfully!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();

        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting assignment: " . $e->getMessage();
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }
    }

    /**
     * View assignment details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $depotId = $_GET['depot_id'] ?? 0;

        if (!$userId || !$depotId) {
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        // Get assignment details with joins
        $sql = "SELECT uda.*, u.username, u.full_name, u.email, d.depot_name, d.location,
                       admin_u.username as assigned_by_name, admin_u.full_name as assigned_by_full_name
                FROM user_depot_assignments uda
                JOIN users u ON uda.user_id = u.user_id
                JOIN depots d ON uda.depot_id = d.depot_id
                JOIN users admin_u ON uda.assigned_by = admin_u.user_id
                WHERE uda.user_id = :user_id AND uda.depot_id = :depot_id";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId, ':depot_id' => $depotId]);
        $assignment = $stmt->fetch();

        if (!$assignment) {
            $_SESSION['error'] = "Assignment not found!";
            header("Location: index.php?controller=depotAssignment&action=index");
            exit();
        }

        include __DIR__ . '/../views/depot_assignments/view.php';
    }

    /**
     * Get assignments for a specific user (AJAX)
     */
    public function apiGetUserAssignments() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;

        if (!$userId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'User ID is required']);
            exit();
        }

        $sql = "SELECT uda.*, d.depot_name, d.location
                FROM user_depot_assignments uda
                JOIN depots d ON uda.depot_id = d.depot_id
                WHERE uda.user_id = :user_id";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $assignments = $stmt->fetchAll();

        header('Content-Type: application/json');
        echo json_encode($assignments);
        exit();
    }

    /**
     * Get assignments for a specific depot (AJAX)
     */
    public function apiGetDepotAssignments() {
        $this->auth->requireRole('admin');

        $depotId = $_GET['depot_id'] ?? 0;

        if (!$depotId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Depot ID is required']);
            exit();
        }

        $sql = "SELECT uda.*, u.username, u.full_name, u.email
                FROM user_depot_assignments uda
                JOIN users u ON uda.user_id = u.user_id
                WHERE uda.depot_id = :depot_id";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':depot_id' => $depotId]);
        $assignments = $stmt->fetchAll();

        header('Content-Type: application/json');
        echo json_encode($assignments);
        exit();
    }

    /**
     * Check if user is assigned to depot (AJAX)
     */
    public function apiCheckAssignment() {
        $this->auth->requireRole('admin');

        $userId = $_GET['user_id'] ?? 0;
        $depotId = $_GET['depot_id'] ?? 0;

        if (!$userId || !$depotId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'User ID and Depot ID are required']);
            exit();
        }

        $assignment = $this->db->selectOne('user_depot_assignments', '*', 
            "user_id = :user_id AND depot_id = :depot_id", 
            [':user_id' => $userId, ':depot_id' => $depotId]);

        header('Content-Type: application/json');
        echo json_encode(['assigned' => !empty($assignment)]);
        exit();
    }
}