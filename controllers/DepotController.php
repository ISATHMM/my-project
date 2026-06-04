<?php
namespace Controllers;

use Classes\Depot;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class DepotController {
    private $depot;
    private $auth;
    private $audit;
    private $db;
    
    public function __construct() {
        $this->depot = new Depot();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }
    
    /**
     * List all depots with search and filter (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $statusFilter = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $filters = [];
        if ($statusFilter) $filters['status'] = $statusFilter;
        
        $depots = $this->depot->getAll($filters);
        
        // Filter by search term if provided
        if ($search) {
            $depots = array_filter($depots, function($depot) use ($search) {
                return stripos($depot['depot_name'], $search) !== false || 
                       stripos($depot['location'], $search) !== false ||
                       stripos($depot['manager_name'], $search) !== false;
            });
        }
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/depots/index.php';
    }
    
    /**
     * Show create depot form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');
        
        $error = null;
        
        include __DIR__ . '/../views/depots/create.php';
    }
    
    /**
     * Store new depot (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validateDepot($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=depot&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for insertion
        $depotData = [
            'depot_name' => $data['depot_name'],
            'location' => $data['location'],
            'contact_number' => $data['contact_number'],
            'manager_name' => $data['manager_name'],
            'parking_capacity' => $data['parking_capacity'] ?? 0,
            'operating_hours_start' => $data['operating_hours_start'] ?? null,
            'operating_hours_end' => $data['operating_hours_end'] ?? null,
            'status' => 'active'
        ];
        
        try {
            $depotId = $this->depot->create($depotData);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'depots',
                $depotId,
                "Created new depot: {$data['depot_name']} at {$data['location']}"
            );
            
            $_SESSION['success'] = "Depot created successfully!";
            header("Location: index.php?controller=depot&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating depot: " . $e->getMessage();
            header("Location: index.php?controller=depot&action=create");
            exit();
        }
    }
    
    /**
     * Update depot via AJAX/Modal (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        $id = $_POST['depot_id'] ?? 0;
        
        // Validate data
        $validation = Validation::validateDepot($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for update
        $depotData = [
            'depot_name' => $data['depot_name'],
            'location' => $data['location'],
            'contact_number' => $data['contact_number'],
            'manager_name' => $data['manager_name'],
            'parking_capacity' => $data['parking_capacity'] ?? 0,
            'operating_hours_start' => $data['operating_hours_start'] ?? null,
            'operating_hours_end' => $data['operating_hours_end'] ?? null
        ];
        
        try {
            $this->depot->update($id, $depotData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'depots',
                $id,
                "Updated depot: {$data['depot_name']}"
            );
            
            $_SESSION['success'] = "Depot updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating depot: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=index");
        exit();
    }
    
    /**
     * Delete depot with cascade delete (Admin only)
     */
    public function delete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            $_SESSION['error'] = "Depot not found!";
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        try {
            // Start transaction for cascade delete
            $this->db->beginTransaction();
            
            // Delete trips linked to schedules under this depot
            $sql = "DELETE t FROM trips t JOIN schedules s ON t.schedule_id = s.schedule_id WHERE s.depot_id = :depot_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':depot_id' => $id]);
            
            // Delete schedules for this depot
            $this->db->delete('schedules', 'depot_id = :depot_id', [':depot_id' => $id]);
            
            // Delete route records for this depot
            $this->db->delete('routes', 'depot_id = :depot_id', [':depot_id' => $id]);
            
            // Delete maintenance logs for buses in this depot
            $sql = "DELETE ml FROM maintenance_logs ml JOIN buses b ON ml.bus_id = b.bus_id WHERE b.depot_id = :depot_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':depot_id' => $id]);
            
            // Delete fuel logs for buses in this depot
            $sql = "DELETE fl FROM fuel_logs fl JOIN buses b ON fl.bus_id = b.bus_id WHERE b.depot_id = :depot_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':depot_id' => $id]);
            
            // Delete bus route history if exists
            $sql = "DELETE br FROM bus_route_history br JOIN buses b ON br.bus_id = b.bus_id WHERE b.depot_id = :depot_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':depot_id' => $id]);
            
            // Delete buses assigned to this depot
            $this->db->delete('buses', 'depot_id = :depot_id', [':depot_id' => $id]);
            
            // Remove user depot assignments referencing this depot
            $this->db->delete('user_depot_assignments', 'depot_id = :depot_id', [':depot_id' => $id]);
            
            // Finally delete the depot
            $this->depot->delete($id);
            
            // Commit transaction
            $this->db->commit();
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'depots',
                $id,
                "Permanently deleted depot and all related data: {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Depot and all related data deleted successfully!";
            
        } catch (\Exception $e) {
            $this->db->rollback();
            $_SESSION['error'] = "Error deleting depot: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=index");
        exit();
    }
    
    /**
     * Toggle depot status (active/inactive) - Admin only
     */
    public function toggleStatus() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            $_SESSION['error'] = "Depot not found!";
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        try {
            $this->depot->toggleStatus($id);
            $newStatus = $depot['status'] === 'active' ? 'deactivated' : 'activated';
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'depots',
                $id,
                "{$newStatus} depot: {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Depot " . ($newStatus === 'activated' ? "activated" : "deactivated") . " successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error changing depot status: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=index");
        exit();
    }
    
    /**
     * Get depot details via API (for modal view) - AJAX
     */
    public function apiGetDepot() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Depot not found']);
            exit();
        }
        
        // Get statistics for the depot
        $statistics = $this->depot->getStatistics($id);
        
        header('Content-Type: application/json');
        echo json_encode([
            'depot' => $depot,
            'statistics' => $statistics
        ]);
        exit();
    }
    
    /**
     * Get depot resources via API (AJAX)
     */
    public function apiGetResources() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Depot not found']);
            exit();
        }
        
        $resources = $this->depot->getDepotResources($id);
        
        header('Content-Type: application/json');
        echo json_encode($resources);
        exit();
    }
    
    /**
     * Get depot statistics via API (AJAX)
     */
    public function apiGetStatistics() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Depot not found']);
            exit();
        }
        
        $statistics = $this->depot->getStatistics($id);
        
        header('Content-Type: application/json');
        echo json_encode($statistics);
        exit();
    }
    
    /**
     * Show assign resources to depot form (Admin only)
     */
    public function assignResources() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $depot = $this->depot->getById($id);
        
        if (!$depot) {
            $_SESSION['error'] = "Depot not found!";
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        // Get unassigned buses
        $unassignedBuses = $this->db->select('buses', '*', 'depot_id IS NULL OR depot_id = 0');
        
        // Get unassigned routes
        $unassignedRoutes = $this->db->select('routes', '*', '(depot_id IS NULL OR depot_id = 0) AND is_active = 1');
        
        // Get unassigned supervisors
        $unassignedSupervisors = $this->db->select(
            'users u JOIN user_roles r ON u.role_id = r.role_id',
            'u.user_id, u.username, u.full_name',
            "r.role_name = 'supervisor' AND u.user_id NOT IN (SELECT user_id FROM user_depot_assignments WHERE depot_id = $id)"
        );
        
        $error = null;
        
        include __DIR__ . '/../views/depots/assign_resources.php';
    }
    
    /**
     * Assign bus to depot (Admin only)
     */
    public function assignBus() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        $depotId = $_POST['depot_id'] ?? 0;
        $busId = $_POST['bus_id'] ?? 0;
        
        try {
            $this->db->update('buses', ['depot_id' => $depotId], 'bus_id = :id', [':id' => $busId]);
            
            // Get bus details for audit log
            $bus = $this->db->selectOne('buses', 'registration_number', 'bus_id = :id', [':id' => $busId]);
            $depot = $this->depot->getById($depotId);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'buses',
                $busId,
                "Assigned bus {$bus['registration_number']} to depot {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Bus assigned to depot successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error assigning bus: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=assignResources&id=$depotId");
        exit();
    }
    
    /**
     * Assign route to depot (Admin only)
     */
    public function assignRoute() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        $depotId = $_POST['depot_id'] ?? 0;
        $routeId = $_POST['route_id'] ?? 0;
        
        try {
            $this->db->update('routes', ['depot_id' => $depotId], 'route_id = :id', [':id' => $routeId]);
            
            // Get route details for audit log
            $route = $this->db->selectOne('routes', 'route_name', 'route_id = :id', [':id' => $routeId]);
            $depot = $this->depot->getById($depotId);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'routes',
                $routeId,
                "Assigned route {$route['route_name']} to depot {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Route assigned to depot successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error assigning route: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=assignResources&id=$depotId");
        exit();
    }
    
    /**
     * Assign supervisor to depot (Admin only)
     */
    public function assignSupervisor() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=depot&action=index");
            exit();
        }
        
        $depotId = $_POST['depot_id'] ?? 0;
        $userId = $_POST['user_id'] ?? 0;
        
        try {
            $this->depot->assignUser($depotId, $userId, $_SESSION['user_id']);
            
            $user = $this->db->selectOne('users', 'username, full_name', 'user_id = :id', [':id' => $userId]);
            $depot = $this->depot->getById($depotId);
            
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'user_depot_assignments',
                null,
                "Assigned supervisor {$user['full_name']} to depot {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Supervisor assigned to depot successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error assigning supervisor: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=assignResources&id=$depotId");
        exit();
    }
    
    /**
     * Remove supervisor from depot (Admin only)
     */
    public function removeSupervisor() {
        $this->auth->requireRole('admin');
        
        $depotId = $_GET['depot_id'] ?? 0;
        $userId = $_GET['user_id'] ?? 0;
        
        try {
            $this->depot->removeUserAssignment($userId, $depotId);
            
            $user = $this->db->selectOne('users', 'username, full_name', 'user_id = :id', [':id' => $userId]);
            $depot = $this->depot->getById($depotId);
            
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'user_depot_assignments',
                null,
                "Removed supervisor {$user['full_name']} from depot {$depot['depot_name']}"
            );
            
            $_SESSION['success'] = "Supervisor removed from depot successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error removing supervisor: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=depot&action=view&id=$depotId");
        exit();
    }
}