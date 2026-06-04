<?php
namespace Controllers;

use Classes\Bus;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class BusController {
    private $bus;
    private $auth;
    private $audit;
    private $db;

    public function __construct() {
        $this->bus = new Bus();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }

    /**
     * List all buses with filters (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $depotFilter = $_GET['depot'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        
        $filters = [];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($statusFilter) $filters['status_id'] = $statusFilter;
        
        $buses = $this->bus->getAll($filters);
        
        // Get filter data for dropdowns
        $depots = $this->db->select('depots', '*', "status = 'active'");
        $statuses = $this->db->select('bus_status', '*', '1=1');
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/buses/index.php';
    }

    /**
     * Show create bus form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');
        
        $db = Database::getInstance();
        $busTypes = $db->select('bus_types', '*', '1=1');
        $fuelTypes = $db->select('fuel_types', '*', '1=1');
        $busStatuses = $db->select('bus_status', '*', '1=1');
        $depots = $db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/buses/create.php';
    }

    /**
     * Store new bus (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validateBus($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=bus&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Check if registration number already exists
        $existing = $this->db->selectOne('buses', 'bus_id', 'registration_number = :reg', [':reg' => $data['registration_number']]);
        if ($existing) {
            $_SESSION['error'] = "Registration number already exists!";
            header("Location: index.php?controller=bus&action=create");
            exit();
        }
        
        // Prepare data for insertion
        $busData = [
            'registration_number' => strtoupper($data['registration_number']),
            'bus_type_id' => $data['bus_type_id'],
            'seating_capacity' => $data['seating_capacity'],
            'fuel_type_id' => $data['fuel_type_id'],
            'current_mileage' => $data['current_mileage'] ?? 0,
            'bus_status_id' => $data['bus_status_id'],
            'depot_id' => $data['depot_id']
        ];
        
        try {
            $busId = $this->bus->create($busData);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'buses',
                $busId,
                "Registered new bus: {$data['registration_number']}"
            );
            
            $_SESSION['success'] = "Bus registered successfully!";
            header("Location: index.php?controller=bus&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error registering bus: " . $e->getMessage();
            header("Location: index.php?controller=bus&action=create");
            exit();
        }
    }

    /**
     * Show edit bus form (Admin only)
     */
    public function edit() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            $_SESSION['error'] = "Bus not found!";
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        $db = Database::getInstance();
        $busTypes = $db->select('bus_types', '*', '1=1');
        $fuelTypes = $db->select('fuel_types', '*', '1=1');
        $busStatuses = $db->select('bus_status', '*', '1=1');
        $depots = $db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/buses/edit.php';
    }

    /**
     * Update bus (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        $id = $_POST['bus_id'] ?? 0;
        
        // Validate data
        $validation = Validation::validateBus($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=bus&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Check if registration number exists for another bus
        $existing = $this->db->selectOne('buses', 'bus_id', 'registration_number = :reg AND bus_id != :id', 
            [':reg' => $data['registration_number'], ':id' => $id]);
        if ($existing) {
            $_SESSION['error'] = "Registration number already exists!";
            header("Location: index.php?controller=bus&action=edit&id=$id");
            exit();
        }
        
        // Prepare data for update
        $busData = [
            'registration_number' => strtoupper($data['registration_number']),
            'bus_type_id' => $data['bus_type_id'],
            'seating_capacity' => $data['seating_capacity'],
            'fuel_type_id' => $data['fuel_type_id'],
            'current_mileage' => $data['current_mileage'] ?? 0,
            'bus_status_id' => $data['bus_status_id'],
            'depot_id' => $data['depot_id']
        ];
        
        try {
            $this->bus->update($id, $busData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'buses',
                $id,
                "Updated bus ID: $id"
            );
            
            $_SESSION['success'] = "Bus updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating bus: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=bus&action=index");
        exit();
    }

    /**
     * View bus details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            $_SESSION['error'] = "Bus not found!";
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        // Get maintenance history
        $maintenanceHistory = $this->bus->getMaintenanceHistory($id);
        
        include __DIR__ . '/../views/buses/view.php';
    }

    /**
     * Soft delete bus (deactivate/retire) - Admin only
     */
    public function softDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            $_SESSION['error'] = "Bus not found!";
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        try {
            $this->bus->softDelete($id);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'buses',
                $id,
                "Deactivated bus: {$bus['registration_number']}"
            );
            
            $_SESSION['success'] = "Bus deactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deactivating bus: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=bus&action=index");
        exit();
    }

    /**
     * Reactivate bus - Admin only
     */
    public function reactivate() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            $_SESSION['error'] = "Bus not found!";
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        try {
            $this->bus->reactivate($id);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'buses',
                $id,
                "Reactivated bus: {$bus['registration_number']}"
            );
            
            $_SESSION['success'] = "Bus reactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error reactivating bus: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=bus&action=index");
        exit();
    }

    /**
     * Hard delete bus (permanent) with cascade - Admin only
     */
    public function delete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            $_SESSION['error'] = "Bus not found!";
            header("Location: index.php?controller=bus&action=index");
            exit();
        }
        
        try {
            // Start transaction for cascade delete
            $this->db->beginTransaction();
            
            // Delete from maintenance_logs
            $this->db->delete('maintenance_logs', 'bus_id = :bus_id', [':bus_id' => $id]);
            
            // Delete from fuel_logs
            $this->db->delete('fuel_logs', 'bus_id = :bus_id', [':bus_id' => $id]);
            
            // Delete from schedules (if any)
            $this->db->delete('schedules', 'bus_id = :bus_id', [':bus_id' => $id]);
            
            // Delete from bus_route_history
            $this->db->delete('bus_route_history', 'bus_id = :bus_id', [':bus_id' => $id]);
            
            // Delete from buses
            $this->bus->delete($id);
            
            // Commit transaction
            $this->db->commit();
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'buses',
                $id,
                "Permanently deleted bus: {$bus['registration_number']}"
            );
            
            $_SESSION['success'] = "Bus permanently deleted successfully!";
            
        } catch (\Exception $e) {
            $this->db->rollback();
            $_SESSION['error'] = "Error deleting bus: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=bus&action=index");
        exit();
    }

    /**
     * Get bus details via API (AJAX)
     */
    public function apiGetBus() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Bus not found']);
            exit();
        }
        
        header('Content-Type: application/json');
        echo json_encode($bus);
        exit();
    }

    /**
     * Get maintenance history via API (AJAX)
     */
    public function apiGetMaintenanceHistory() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $bus = $this->bus->getById($id);
        
        if (!$bus) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Bus not found']);
            exit();
        }
        
        $history = $this->bus->getMaintenanceHistory($id);
        
        header('Content-Type: application/json');
        echo json_encode($history);
        exit();
    }
}