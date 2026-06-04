<?php
namespace Controllers;

use Classes\Maintenance;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class MaintenanceController {
    private $maintenance;
    private $auth;
    private $audit;
    private $db;

    public function __construct() {
        $this->maintenance = new Maintenance();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }

    /**
     * List all maintenance records with role-based filtering
     */
    public function index() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        // Role-based depot filtering
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            if (!$depotId) {
                $_SESSION['error'] = "You are not assigned to any depot!";
                header("Location: index.php?controller=dashboard&action=supervisor");
                exit();
            }
        }

        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $busId = $_GET['bus_id'] ?? '';
        $typeId = $_GET['type_id'] ?? '';
        
        // If supervisor, force depot filter (admins can choose)
        if ($role == 'supervisor') {
            $depotFilter = $depotId;
        } else {
            $depotFilter = $_GET['depot_id'] ?? '';
        }

        $filters = [];
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($busId) $filters['bus_id'] = $busId;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($typeId) $filters['type_id'] = $typeId;

        $maintenances = $this->maintenance->getAll($filters);

        // Get filter data for dropdowns
        if ($role == 'admin') {
            $depots = $this->db->select('depots', '*', "status = 'active'");
        } else {
            $depots = $this->db->select('depots', '*', "depot_id = $depotId AND status = 'active'");
        }
        
        $buses = $this->db->select('buses', 'bus_id, registration_number');
        $maintenanceTypes = $this->maintenance->getMaintenanceTypes();

        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);

        // Use different view based on role
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/maintenance/supervisor_index.php';
        } else {
            include __DIR__ . '/../views/maintenance/index.php';
        }
    }

    /**
     * Show create maintenance record form
     */
    public function create() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        // Get supervisor's depot if applicable
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            if (!$depotId) {
                $_SESSION['error'] = "You are not assigned to any depot!";
                header("Location: index.php?controller=dashboard&action=supervisor");
                exit();
            }
        }
        
        // Get buses - filter by depot for supervisor
        if ($depotId) {
            $buses = $this->db->select('buses', 'bus_id, registration_number', "depot_id = $depotId");
        } else {
            $buses = $this->db->select('buses', 'bus_id, registration_number');
        }
        
        $depots = $this->db->select('depots', '*', "status = 'active'");
        $maintenanceTypes = $this->maintenance->getMaintenanceTypes();
        
        // Auto-suggest next maintenance due date based on type
        if (isset($_GET['type_id']) && isset($_GET['maintenance_date'])) {
            $nextDue = $this->maintenance->calculateNextDueDate($_GET['maintenance_date'], $_GET['type_id']);
        } else {
            $nextDue = null;
        }

        $error = null;
        
        // Use different view based on role
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/maintenance/supervisor_create.php';
        } else {
            include __DIR__ . '/../views/maintenance/create.php';
        }
    }

    /**
     * Store new maintenance record
     */
    public function store() {
        $this->auth->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }

        $role = $_SESSION['role'];
        $depotId = null;
        
        // For supervisor, verify bus belongs to their depot
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            // Verify bus belongs to supervisor's depot
            $busCheck = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $_POST['bus_id']]);
            if (!$busCheck || $busCheck['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only add maintenance for buses in your depot!";
                header("Location: index.php?controller=maintenance&action=create");
                exit();
            }
        }

        // Validate data
        $validation = Validation::validateMaintenanceLog($_POST);

        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=maintenance&action=create");
            exit();
        }

        $data = $validation['data'];
        
        // Auto-calculate next maintenance due if not provided
        $nextDue = $data['next_maintenance_due'] ?? null;
        if (!$nextDue && isset($data['maintenance_type_id'])) {
            $nextDue = $this->maintenance->calculateNextDueDate($data['maintenance_date'], $data['maintenance_type_id'], $data['cost']);
        }

        // Prepare data for insertion
        $maintenanceData = [
            'bus_id' => $data['bus_id'],
            'maintenance_date' => $data['maintenance_date'],
            'maintenance_type_id' => $data['maintenance_type_id'],
            'description' => $data['description'] ?? '',
            'cost' => $data['cost'],
            'next_maintenance_due' => $nextDue,
            'recorded_by' => $_SESSION['user_id']
        ];

        try {
            $maintenanceId = $this->maintenance->log($maintenanceData);

            // Get bus details for audit log
            $bus = $this->db->selectOne('buses', 'registration_number', 'bus_id = :id', [':id' => $data['bus_id']]);

            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'maintenance_logs',
                $maintenanceId,
                "Created maintenance record for bus: {$bus['registration_number']} - Cost: Rs {$data['cost']}"
            );

            $_SESSION['success'] = "Maintenance record saved successfully!";
            
            if ($role == 'supervisor') {
                header("Location: index.php?controller=maintenance&action=supervisorHistory");
            } else {
                header("Location: index.php?controller=maintenance&action=index");
            }
            exit();

        } catch (\Exception $e) {
            $_SESSION['error'] = "Error saving maintenance record: " . $e->getMessage();
            header("Location: index.php?controller=maintenance&action=create");
            exit();
        }
    }

    /**
     * Show edit maintenance record form
     */
    public function edit() {
        $this->auth->requireLogin();

        $id = $_GET['id'] ?? 0;
        $maintenance = $this->maintenance->getById($id);

        if (!$maintenance) {
            $_SESSION['error'] = "Maintenance record not found!";
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        // For supervisor, verify record belongs to their depot
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            // Get bus depot from maintenance record
            $bus = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $maintenance['bus_id']]);
            if (!$bus || $bus['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only edit maintenance records for buses in your depot!";
                header("Location: index.php?controller=maintenance&action=supervisorHistory");
                exit();
            }
        }
        
        // Get buses - filter by depot for supervisor
        if ($depotId) {
            $buses = $this->db->select('buses', 'bus_id, registration_number', "depot_id = $depotId");
        } else {
            $buses = $this->db->select('buses', 'bus_id, registration_number');
        }
        
        $depots = $this->db->select('depots', '*', "status = 'active'");
        $maintenanceTypes = $this->maintenance->getMaintenanceTypes();

        $error = null;
        
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/maintenance/supervisor_edit.php';
        } else {
            include __DIR__ . '/../views/maintenance/edit.php';
        }
    }

    /**
     * Update maintenance record
     */
    public function update() {
        $this->auth->requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }

        $id = $_POST['maintenance_id'] ?? 0;
        $role = $_SESSION['role'];
        
        // Get existing record for verification
        $existing = $this->maintenance->getById($id);
        if (!$existing) {
            $_SESSION['error'] = "Maintenance record not found!";
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }
        
        // For supervisor, verify record belongs to their depot
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            $bus = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $existing['bus_id']]);
            if (!$bus || $bus['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only edit maintenance records for buses in your depot!";
                header("Location: index.php?controller=maintenance&action=supervisorHistory");
                exit();
            }
        }

        // Validate data
        $validation = Validation::validateMaintenanceLog($_POST);

        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=maintenance&action=edit&id=$id");
            exit();
        }

        $data = $validation['data'];
        
        // Auto-calculate next maintenance due if not provided
        $nextDue = $data['next_maintenance_due'] ?? null;
        if (!$nextDue && isset($data['maintenance_type_id'])) {
            $nextDue = $this->maintenance->calculateNextDueDate($data['maintenance_date'], $data['maintenance_type_id'], $data['cost']);
        }

        // Prepare data for update
        $maintenanceData = [
            'bus_id' => $data['bus_id'],
            'maintenance_date' => $data['maintenance_date'],
            'maintenance_type_id' => $data['maintenance_type_id'],
            'description' => $data['description'] ?? '',
            'cost' => $data['cost'],
            'next_maintenance_due' => $nextDue
        ];

        try {
            $this->maintenance->update($id, $maintenanceData);

            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'maintenance_logs',
                $id,
                "Updated maintenance record ID: $id"
            );

            $_SESSION['success'] = "Maintenance record updated successfully!";

        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating maintenance record: " . $e->getMessage();
        }

        if ($role == 'supervisor') {
            header("Location: index.php?controller=maintenance&action=supervisorHistory");
        } else {
            header("Location: index.php?controller=maintenance&action=index");
        }
        exit();
    }

    /**
     * Delete maintenance record
     */
    public function delete() {
        $this->auth->requireRole('admin'); // Only admin can delete

        $id = $_GET['id'] ?? 0;
        $maintenance = $this->maintenance->getById($id);

        if (!$maintenance) {
            $_SESSION['error'] = "Maintenance record not found!";
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }

        try {
            $this->maintenance->delete($id);

            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'maintenance_logs',
                $id,
                "Deleted maintenance record for bus: {$maintenance['registration_number']}"
            );

            $_SESSION['success'] = "Maintenance record deleted successfully!";

        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting maintenance record: " . $e->getMessage();
        }

        header("Location: index.php?controller=maintenance&action=index");
        exit();
    }

    /**
     * View maintenance record details
     */
    public function view() {
        $this->auth->requireLogin();

        $id = $_GET['id'] ?? 0;
        $maintenance = $this->maintenance->getById($id);

        if (!$maintenance) {
            $_SESSION['error'] = "Maintenance record not found!";
            header("Location: index.php?controller=maintenance&action=index");
            exit();
        }
        
        $role = $_SESSION['role'];
        
        // For supervisor, verify record belongs to their depot
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            $bus = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $maintenance['bus_id']]);
            if (!$bus || $bus['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only view maintenance records for buses in your depot!";
                header("Location: index.php?controller=maintenance&action=supervisorHistory");
                exit();
            }
        }

        // Log view action
        $this->audit->logView(
            $_SESSION['user_id'],
            'maintenance_logs',
            $id
        );
        
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/maintenance/supervisor_view.php';
        } else {
            include __DIR__ . '/../views/maintenance/view.php';
        }
    }

    /**
     * Supervisor-specific maintenance history view
     */
    public function supervisorHistory() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's depot
        $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $depot = $stmt->fetch();
        $depotId = $depot ? $depot['depot_id'] : null;
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=dashboard&action=supervisor");
            exit();
        }
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');
        $busFilter = $_GET['bus'] ?? '';
        $typeFilter = $_GET['type'] ?? '';
        
        // Get records for this depot only
        $filters = [
            'depot_id' => $depotId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ];
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($typeFilter) $filters['type_id'] = $typeFilter;
        
        $records = $this->maintenance->getAll($filters);
        
        // Get filter data
        $buses = $this->db->select('buses', 'bus_id, registration_number', "depot_id = $depotId");
        $maintenanceTypes = $this->maintenance->getMaintenanceTypes();
        $depotName = $this->db->selectOne('depots', 'depot_name', "depot_id = $depotId");
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/maintenance/supervisor_history.php';
    }

    /**
     * Maintenance report page
     */
    public function report() {
        $this->auth->requireRole('admin');

        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;
        $depotId = $_GET['depot_id'] ?? null;

        $report = $this->maintenance->getMaintenanceReport($dateFrom, $dateTo, $depotId);
        $depots = $this->db->select('depots', '*', "status = 'active'");

        include __DIR__ . '/../views/maintenance/report.php';
    }

    /**
     * Export maintenance records to CSV
     */
    public function export() {
        $this->auth->requireRole('admin');

        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $busId = $_GET['bus_id'] ?? '';
        $depotId = $_GET['depot_id'] ?? '';
        $typeId = $_GET['type_id'] ?? '';

        $filters = [];
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($busId) $filters['bus_id'] = $busId;
        if ($depotId) $filters['depot_id'] = $depotId;
        if ($typeId) $filters['type_id'] = $typeId;

        $records = $this->maintenance->getAll($filters);
        $csv = $this->maintenance->exportToCSV($records);

        // Log export action
        $this->audit->logExport(
            $_SESSION['user_id'],
            'maintenance_logs',
            'Exported maintenance records to CSV'
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="maintenance_records_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));

        echo $csv;
        exit();
    }

    /**
     * Get upcoming maintenance (AJAX)
     */
    public function apiGetUpcoming() {
        $this->auth->requireLogin();

        $days = $_GET['days'] ?? 7;
        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $upcoming = $this->maintenance->getUpcomingMaintenance($days, $depotId);

        header('Content-Type: application/json');
        echo json_encode($upcoming);
        exit();
    }

    /**
     * Get overdue maintenance (AJAX)
     */
    public function apiGetOverdue() {
        $this->auth->requireLogin();

        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $overdue = $this->maintenance->getOverdueMaintenance($depotId);

        header('Content-Type: application/json');
        echo json_encode($overdue);
        exit();
    }

    /**
     * Get maintenance summary statistics (AJAX)
     */
    public function apiGetSummary() {
        $this->auth->requireLogin();

        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $summary = $this->maintenance->getSummary($startDate, $endDate, $depotId);

        header('Content-Type: application/json');
        echo json_encode($summary);
        exit();
    }

    /**
     * Get maintenance by type (AJAX)
     */
    public function apiGetByType() {
        $this->auth->requireLogin();

        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $byType = $this->maintenance->getByType($startDate, $endDate, $depotId);

        header('Content-Type: application/json');
        echo json_encode($byType);
        exit();
    }

    /**
     * Get monthly maintenance trends (AJAX)
     */
    public function apiGetMonthlyTrends() {
        $this->auth->requireLogin();

        $months = $_GET['months'] ?? 6;
        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $trends = $this->maintenance->getMonthlyTrends($months, $depotId);

        header('Content-Type: application/json');
        echo json_encode($trends);
        exit();
    }

    /**
     * Get maintenance recommendations (AJAX)
     */
    public function apiGetRecommendations() {
        $this->auth->requireLogin();

        $depotId = $_GET['depot_id'] ?? null;
        
        $role = $_SESSION['role'];
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }

        $recommendations = $this->maintenance->getRecommendations($depotId);

        header('Content-Type: application/json');
        echo json_encode($recommendations);
        exit();
    }
    
    /**
     * Calculate next due date via AJAX
     */
    public function apiCalculateNextDue() {
        $this->auth->requireLogin();
        
        $maintenanceDate = $_GET['maintenance_date'] ?? date('Y-m-d');
        $typeId = $_GET['type_id'] ?? 1;
        $cost = $_GET['cost'] ?? null;
        
        $nextDue = $this->maintenance->calculateNextDueDate($maintenanceDate, $typeId, $cost);
        
        header('Content-Type: application/json');
        echo json_encode(['next_due_date' => $nextDue]);
        exit();
    }
}