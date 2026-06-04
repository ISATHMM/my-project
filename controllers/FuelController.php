<?php
namespace Controllers;

use Classes\Fuel;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class FuelController {
    private $fuel;
    private $auth;
    private $audit;
    private $db;
    
    public function __construct() {
        $this->fuel = new Fuel();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
    }
    
    /**
     * List all fuel records (Staff and Admin)
     */
    public function index() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        // Role-based depot filtering for supervisor
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        // Get filter parameters
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $busFilter = $_GET['bus'] ?? '';
        $routeFilter = $_GET['route'] ?? '';
        $driverFilter = $_GET['driver'] ?? '';
        $depotFilter = $_GET['depot'] ?? ($depotId ?: '');
        
        $filters = [];
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($routeFilter) $filters['route_id'] = $routeFilter;
        if ($driverFilter) $filters['driver_id'] = $driverFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $fuelLogs = $this->fuel->getAll($filters);
        
        // Get filter data for dropdowns
        $depots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");
        $buses = $this->db->select('buses', 'bus_id, registration_number ORDER BY registration_number');
        $routes = $this->db->select('routes', 'route_id, route_name', 'is_active = 1 ORDER BY route_name');
        $drivers = $this->db->select('drivers', 'driver_id, driver_name ORDER BY driver_name');
        
        // Get monthly trends for admin
        $monthlyTrends = [];
        if ($role == 'admin') {
            $monthlyTrends = $this->fuel->getMonthlyTrends(6, $depotFilter ?: null);
        }
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/fuel/index.php';
    }
    
    /**
     * Show create fuel record form (Staff and Admin)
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
            $buses = $this->db->select('buses', 'bus_id, registration_number', "depot_id = $depotId AND bus_status_id = 1 ORDER BY registration_number");
        } else {
            $buses = $this->db->select('buses', 'bus_id, registration_number', "bus_status_id = 1 ORDER BY registration_number");
        }
        
        $error = null;
        
        include __DIR__ . '/../views/fuel/create.php';
    }
    
    /**
     * Store new fuel record (Staff and Admin)
     */
    public function store() {
        $this->auth->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=fuel&action=index");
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
                $_SESSION['error'] = "You can only add fuel records for buses in your depot!";
                header("Location: index.php?controller=fuel&action=create");
                exit();
            }
        }
        
        // Validate data
        $validation = Validation::validateFuelLog($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=fuel&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for insertion
        $fuelData = [
            'bus_id' => $data['bus_id'],
            'fuel_date' => $data['fuel_date'],
            'fuel_liters' => $data['fuel_liters'],
            'fuel_cost' => $data['fuel_cost'],
            'odometer_reading' => $data['odometer_reading'] ?? 0,
            'recorded_by' => $_SESSION['user_id']
        ];
        
        try {
            $fuelId = $this->fuel->record($fuelData);
            
            // Get bus details for audit log
            $bus = $this->db->selectOne('buses', 'registration_number', 'bus_id = :id', [':id' => $data['bus_id']]);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'fuel_logs',
                $fuelId,
                "Recorded fuel consumption for bus: {$bus['registration_number']} - {$data['fuel_liters']} L at Rs {$data['fuel_cost']}"
            );
            
            $_SESSION['success'] = "Fuel record saved successfully!";
            header("Location: index.php?controller=fuel&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error saving fuel record: " . $e->getMessage();
            header("Location: index.php?controller=fuel&action=create");
            exit();
        }
    }
    
    /**
     * Show edit fuel record form (Staff and Admin)
     */
    public function edit() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $fuel = $this->fuel->getById($id);
        
        if (!$fuel) {
            $_SESSION['error'] = "Fuel record not found!";
            header("Location: index.php?controller=fuel&action=index");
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
            
            // Get bus depot from fuel record
            $bus = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $fuel['bus_id']]);
            if (!$bus || $bus['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only edit fuel records for buses in your depot!";
                header("Location: index.php?controller=fuel&action=index");
                exit();
            }
        }
        
        // Get buses for dropdown
        if ($depotId) {
            $buses = $this->db->select('buses', 'bus_id, registration_number', "depot_id = $depotId ORDER BY registration_number");
        } else {
            $buses = $this->db->select('buses', 'bus_id, registration_number', "1=1 ORDER BY registration_number");
        }
        
        $error = null;
        
        include __DIR__ . '/../views/fuel/edit.php';
    }
    
    /**
     * Update fuel record (Staff and Admin)
     */
    public function update() {
        $this->auth->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=fuel&action=index");
            exit();
        }
        
        $id = $_POST['fuel_log_id'] ?? 0;
        $role = $_SESSION['role'];
        
        // Get existing record for verification
        $existing = $this->fuel->getById($id);
        if (!$existing) {
            $_SESSION['error'] = "Fuel record not found!";
            header("Location: index.php?controller=fuel&action=index");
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
                $_SESSION['error'] = "You can only edit fuel records for buses in your depot!";
                header("Location: index.php?controller=fuel&action=index");
                exit();
            }
        }
        
        // Validate data
        $validation = Validation::validateFuelLog($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=fuel&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for update
        $fuelData = [
            'bus_id' => $data['bus_id'],
            'fuel_date' => $data['fuel_date'],
            'fuel_liters' => $data['fuel_liters'],
            'fuel_cost' => $data['fuel_cost'],
            'odometer_reading' => $data['odometer_reading'] ?? 0
        ];
        
        try {
            $this->fuel->update($id, $fuelData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'fuel_logs',
                $id,
                "Updated fuel record ID: $id"
            );
            
            $_SESSION['success'] = "Fuel record updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating fuel record: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=fuel&action=index");
        exit();
    }
    
    /**
     * Delete fuel record (Admin only - soft delete for staff)
     */
    public function delete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $fuel = $this->fuel->getById($id);
        
        if (!$fuel) {
            $_SESSION['error'] = "Fuel record not found!";
            header("Location: index.php?controller=fuel&action=index");
            exit();
        }
        
        try {
            $this->fuel->delete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'fuel_logs',
                $id,
                "Deleted fuel record for bus: {$fuel['registration_number']} on {$fuel['fuel_date']}"
            );
            
            $_SESSION['success'] = "Fuel record deleted successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting fuel record: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=fuel&action=index");
        exit();
    }
    
    /**
     * View fuel record details (Staff and Admin)
     */
    public function view() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $fuel = $this->fuel->getById($id);
        
        if (!$fuel) {
            $_SESSION['error'] = "Fuel record not found!";
            header("Location: index.php?controller=fuel&action=index");
            exit();
        }
        
        $role = $_SESSION['role'];
        
        // For supervisor, verify record belongs to their depot
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
            
            $bus = $this->db->selectOne('buses', 'depot_id', 'bus_id = :id', [':id' => $fuel['bus_id']]);
            if (!$bus || $bus['depot_id'] != $depotId) {
                $_SESSION['error'] = "You can only view fuel records for buses in your depot!";
                header("Location: index.php?controller=fuel&action=index");
                exit();
            }
        }
        
        // Calculate fuel efficiency
        $efficiency = $this->fuel->calculateFuelEfficiency($fuel['bus_id']);
        
        // Get fuel history for this bus
        $fuelHistory = $this->fuel->getByBus($fuel['bus_id'], 10);
        
        // Log view action
        $this->audit->logView(
            $_SESSION['user_id'],
            'fuel_logs',
            $id
        );
        
        include __DIR__ . '/../views/fuel/view.php';
    }
    
    /**
     * Fuel history with filters (Staff and Admin)
     */
    public function history() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-t');
        $busFilter = $_GET['bus'] ?? '';
        $depotFilter = $_GET['depot'] ?? ($depotId ?: '');
        
        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ];
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $records = $this->fuel->getAll($filters);
        
        // Get filter data
        $depots = $this->db->select('depots', '*', "status = 'active' ORDER BY depot_name");
        $buses = $this->db->select('buses', 'bus_id, registration_number ORDER BY registration_number');
        
        include __DIR__ . '/../views/fuel/history.php';
    }
    
    /**
     * Fuel efficiency report (Admin only)
     */
    public function efficiencyReport() {
        $this->auth->requireRole('admin');
        
        $depotId = $_GET['depot'] ?? null;
        
        $ranking = $this->fuel->getEfficiencyRanking($depotId);
        $summary = $this->fuel->getSummary(null, null, $depotId);
        $monthlyTrends = $this->fuel->getMonthlyTrends(6, $depotId);
        $inefficientBuses = $this->fuel->getInefficientBuses(10, $depotId);
        
        include __DIR__ . '/../views/fuel/efficiency_report.php';
    }
    
    /**
     * Eco-efficiency report (Admin only)
     */
    public function ecoReport() {
        $this->auth->requireRole('admin');
        
        $depotId = $_GET['depot'] ?? null;
        
        $report = $this->fuel->getEcoEfficiencyReport($depotId);
        
        include __DIR__ . '/../views/fuel/eco_report.php';
    }
    
    /**
     * Export fuel records to CSV (Admin only)
     */
    public function export() {
        $this->auth->requireRole('admin');
        
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $busFilter = $_GET['bus'] ?? '';
        $routeFilter = $_GET['route'] ?? '';
        $driverFilter = $_GET['driver'] ?? '';
        $depotFilter = $_GET['depot'] ?? '';
        
        $filters = [];
        if ($dateFrom) $filters['date_from'] = $dateFrom;
        if ($dateTo) $filters['date_to'] = $dateTo;
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($routeFilter) $filters['route_id'] = $routeFilter;
        if ($driverFilter) $filters['driver_id'] = $driverFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $records = $this->fuel->getAll($filters);
        
        $csv = $this->fuel->exportToCSV($records);
        
        // Log export action
        $this->audit->logExport(
            $_SESSION['user_id'],
            'fuel_logs',
            'Exported fuel records to CSV'
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="fuel_report_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        
        echo $csv;
        exit();
    }
    
    // ==================== AJAX API METHODS ====================
    
    /**
     * Get fuel summary by depot (AJAX)
     */
    public function apiGetByDepot() {
        $this->auth->requireLogin();
        
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        
        $byDepot = $this->fuel->getByDepot($startDate, $endDate);
        
        header('Content-Type: application/json');
        echo json_encode($byDepot);
        exit();
    }
    
    /**
     * Get fuel summary by bus (AJAX)
     */
    public function apiGetByBus() {
        $this->auth->requireLogin();
        
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        $depotId = $_GET['depot_id'] ?? null;
        
        $byBus = $this->fuel->getByBusSummary($startDate, $endDate, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($byBus);
        exit();
    }
    
    /**
     * Get monthly fuel trends (AJAX)
     */
    public function apiGetMonthlyTrends() {
        $this->auth->requireLogin();
        
        $months = $_GET['months'] ?? 6;
        $depotId = $_GET['depot_id'] ?? null;
        
        $trends = $this->fuel->getMonthlyTrends($months, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($trends);
        exit();
    }
    
    /**
     * Get inefficient buses (AJAX)
     */
    public function apiGetInefficientBuses() {
        $this->auth->requireLogin();
        
        $limit = $_GET['limit'] ?? 5;
        $depotId = $_GET['depot_id'] ?? null;
        
        $inefficientBuses = $this->fuel->getInefficientBuses($limit, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($inefficientBuses);
        exit();
    }
    
    /**
     * Get fuel summary (AJAX)
     */
    public function apiGetSummary() {
        $this->auth->requireLogin();
        
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        $depotId = $_GET['depot_id'] ?? null;
        
        $summary = $this->fuel->getSummary($startDate, $endDate, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($summary);
        exit();
    }
    
    /**
     * Get fuel efficiency ranking (AJAX)
     */
    public function apiGetEfficiencyRanking() {
        $this->auth->requireLogin();
        
        $depotId = $_GET['depot_id'] ?? null;
        
        $ranking = $this->fuel->getEfficiencyRanking($depotId);
        
        header('Content-Type: application/json');
        echo json_encode($ranking);
        exit();
    }
    
    /**
     * Get last odometer reading for a bus (AJAX)
     */
    public function apiGetLastOdometer() {
        $this->auth->requireLogin();
        
        $busId = $_GET['bus_id'] ?? 0;
        
        if (!$busId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Bus ID is required']);
            exit();
        }
        
        $lastReading = $this->fuel->getLastOdometerReading($busId);
        
        header('Content-Type: application/json');
        echo json_encode(['odometer_reading' => $lastReading ?? 0]);
        exit();
    }
}