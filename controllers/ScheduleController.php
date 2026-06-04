<?php
namespace Controllers;

use Classes\Schedule;
use Classes\Trip;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;
use Config\Database;

class ScheduleController {
    private $schedule;
    private $trip;
    private $auth;
    private $audit;
    
    public function __construct() {
        $this->schedule = new Schedule();
        $this->trip = new Trip();
        $this->auth = new Auth();
        $this->audit = new Audit();
    }
    
    /**
     * List all schedules (Staff and Admin)
     */
    public function index() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $db = Database::getInstance();
            $stmt = $db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $dateFilter = $_GET['date'] ?? date('Y-m-d');
        $depotFilter = $_GET['depot'] ?? ($depotId ?: '');
        $statusFilter = $_GET['status'] ?? '';
        
        $filters = ['date' => $dateFilter];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($statusFilter) $filters['status_id'] = $statusFilter;
        
        $schedules = $this->schedule->getAll($filters);
        
        // Get filter data for dropdowns
        $db = Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active'");
        $statuses = $this->schedule->getStatuses();
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        $conflictError = $_SESSION['conflict_error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error'], $_SESSION['conflict_error']);
        
        include __DIR__ . '/../views/schedules/index.php';
    }
    
    /**
     * Show create schedule form (Staff and Admin)
     */
    public function create() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $db = Database::getInstance();
            $stmt = $db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $db = Database::getInstance();
        $routes = $db->select('routes', 'route_id, route_name', 'is_active = 1');
        $buses = $db->select('buses', 'bus_id, registration_number', 'bus_status_id = 1');
        $drivers = $db->select('drivers', 'driver_id, driver_name', 'driver_status_id = 1');
        $scheduleTypes = $this->schedule->getTypes();
        $depots = $db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/schedules/create.php';
    }
    
    /**
     * Store new schedule (Staff and Admin)
     */
    public function store() {
        $this->auth->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validateSchedule($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=schedule&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for insertion
        $scheduleData = [
            'route_id' => $data['route_id'],
            'bus_id' => $data['bus_id'],
            'driver_id' => $data['driver_id'],
            'departure_time' => $data['departure_time'],
            'arrival_time' => $data['arrival_time'],
            'schedule_date' => $data['schedule_date'],
            'schedule_type_id' => $data['schedule_type_id'] ?? 1,
            'depot_id' => $data['depot_id'],
            'created_by' => $_SESSION['user_id']
        ];
        
        try {
            $scheduleId = $this->schedule->create($scheduleData);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'schedules',
                $scheduleId,
                "Created new schedule for route ID: {$data['route_id']} on {$data['schedule_date']}"
            );
            
            $_SESSION['success'] = "Schedule created successfully!";
            header("Location: index.php?controller=schedule&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['conflict_error'] = $e->getMessage();
            header("Location: index.php?controller=schedule&action=create");
            exit();
        }
    }
    
    /**
     * Show edit schedule form (Staff and Admin)
     */
    public function edit() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $schedule = $this->schedule->getById($id);
        
        if (!$schedule) {
            $_SESSION['error'] = "Schedule not found!";
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        $db = Database::getInstance();
        $routes = $db->select('routes', 'route_id, route_name', 'is_active = 1');
        $buses = $db->select('buses', 'bus_id, registration_number', 'bus_status_id = 1');
        $drivers = $db->select('drivers', 'driver_id, driver_name', 'driver_status_id = 1');
        $scheduleTypes = $this->schedule->getTypes();
        $scheduleStatuses = $this->schedule->getStatuses();
        $depots = $db->select('depots', '*', "status = 'active'");
        
        $error = null;
        
        include __DIR__ . '/../views/schedules/edit.php';
    }
    
    /**
     * Update schedule (Staff and Admin)
     */
    public function update() {
        $this->auth->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        $id = $_POST['schedule_id'] ?? 0;
        
        // Validate data
        $validation = Validation::validateSchedule($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=schedule&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for update
        $scheduleData = [
            'route_id' => $data['route_id'],
            'bus_id' => $data['bus_id'],
            'driver_id' => $data['driver_id'],
            'departure_time' => $data['departure_time'],
            'arrival_time' => $data['arrival_time'],
            'schedule_date' => $data['schedule_date'],
            'schedule_type_id' => $data['schedule_type_id'] ?? 1,
            'schedule_status_id' => $data['schedule_status_id'] ?? 1,
            'depot_id' => $data['depot_id']
        ];
        
        try {
            $this->schedule->update($id, $scheduleData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'schedules',
                $id,
                "Updated schedule ID: $id"
            );
            
            $_SESSION['success'] = "Schedule updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['conflict_error'] = $e->getMessage();
            header("Location: index.php?controller=schedule&action=edit&id=$id");
            exit();
        }
        
        header("Location: index.php?controller=schedule&action=index");
        exit();
    }
    
    /**
     * Delete schedule (soft delete - set status to cancelled) (Staff and Admin)
     */
    public function delete() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $schedule = $this->schedule->getById($id);
        
        if (!$schedule) {
            $_SESSION['error'] = "Schedule not found!";
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        try {
            $this->schedule->delete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'schedules',
                $id,
                "Cancelled schedule ID: $id for route: {$schedule['route_name']}"
            );
            
            $_SESSION['success'] = "Schedule cancelled successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error cancelling schedule: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=schedule&action=index");
        exit();
    }
    
    /**
     * Hard delete schedule (permanent) (Admin only)
     */
    public function hardDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $schedule = $this->schedule->getById($id);
        
        if (!$schedule) {
            $_SESSION['error'] = "Schedule not found!";
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        try {
            $this->schedule->hardDelete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'schedules',
                $id,
                "Permanently deleted schedule ID: $id"
            );
            
            $_SESSION['success'] = "Schedule permanently deleted successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting schedule: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=schedule&action=index");
        exit();
    }
    
    /**
     * View schedule details (Staff and Admin)
     */
    public function view() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $schedule = $this->schedule->getById($id);
        
        if (!$schedule) {
            $_SESSION['error'] = "Schedule not found!";
            header("Location: index.php?controller=schedule&action=index");
            exit();
        }
        
        // Get trip details for this schedule
        $trip = $this->trip->getByScheduleId($id);
        
        include __DIR__ . '/../views/schedules/view.php';
    }
    
    /**
     * Calendar view (Staff and Admin)
     */
    public function calendar() {
        $this->auth->requireLogin();
        
        $month = $_GET['month'] ?? date('m');
        $year = $_GET['year'] ?? date('Y');
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $db = Database::getInstance();
            $stmt = $db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $events = $this->schedule->getCalendarEvents($month, $year, $depotId);
        
        // Get depot name for supervisor
        $depotName = '';
        if ($role == 'supervisor' && $depotId) {
            $db = Database::getInstance();
            $stmt = $db->getConnection()->prepare("SELECT depot_name FROM depots WHERE depot_id = ?");
            $stmt->execute([$depotId]);
            $depotName = $stmt->fetchColumn();
        }
        
        include __DIR__ . '/../views/schedules/calendar.php';
    }
    
    /**
     * Get available buses for a time slot (AJAX)
     */
    public function apiGetAvailableBuses() {
        $this->auth->requireLogin();
        
        $date = $_GET['date'] ?? '';
        $timeFrom = $_GET['time_from'] ?? '';
        $timeTo = $_GET['time_to'] ?? '';
        $depotId = $_GET['depot_id'] ?? null;
        
        if (!$date || !$timeFrom || !$timeTo) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Date, time_from, and time_to are required']);
            exit();
        }
        
        $availableBuses = $this->schedule->getAvailableBuses($date, $timeFrom, $timeTo, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($availableBuses);
        exit();
    }
    
    /**
     * Get available drivers for a time slot (AJAX)
     */
    public function apiGetAvailableDrivers() {
        $this->auth->requireLogin();
        
        $date = $_GET['date'] ?? '';
        $timeFrom = $_GET['time_from'] ?? '';
        $timeTo = $_GET['time_to'] ?? '';
        $depotId = $_GET['depot_id'] ?? null;
        
        if (!$date || !$timeFrom || !$timeTo) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Date, time_from, and time_to are required']);
            exit();
        }
        
        $availableDrivers = $this->schedule->getAvailableDrivers($date, $timeFrom, $timeTo, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($availableDrivers);
        exit();
    }
    
    /**
     * Check conflicts in real-time (AJAX)
     */
    public function apiCheckConflicts() {
        $this->auth->requireLogin();
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        $busId = $data['bus_id'] ?? 0;
        $driverId = $data['driver_id'] ?? 0;
        $departureTime = $data['departure_time'] ?? '';
        $arrivalTime = $data['arrival_time'] ?? '';
        $scheduleDate = $data['schedule_date'] ?? '';
        $scheduleId = $data['schedule_id'] ?? null;
        
        if (!$busId || !$driverId || !$departureTime || !$arrivalTime || !$scheduleDate) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Missing required parameters']);
            exit();
        }
        
        $conflicts = $this->schedule->checkConflicts($busId, $driverId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId);
        
        header('Content-Type: application/json');
        echo json_encode($conflicts);
        exit();
    }
    
    /**
     * Export schedules to CSV (Admin only)
     */
    public function export() {
        $this->auth->requireRole('admin');
        
        $dateFilter = $_GET['date'] ?? date('Y-m-d');
        $depotFilter = $_GET['depot'] ?? '';
        
        $filters = ['date' => $dateFilter];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $schedules = $this->schedule->getAll($filters);
        
        $csv = $this->schedule->exportToCSV($schedules);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="schedules_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        
        echo $csv;
        exit();
    }
    
    /**
     * Get schedule statistics (AJAX)
     */
    public function apiGetStatistics() {
        $this->auth->requireLogin();
        
        $depotId = $_GET['depot_id'] ?? null;
        
        $statistics = $this->schedule->getStatistics($depotId);
        
        header('Content-Type: application/json');
        echo json_encode($statistics);
        exit();
    }
    
    /**
     * Get upcoming schedules (AJAX)
     */
    public function apiGetUpcoming() {
        $this->auth->requireLogin();
        
        $depotId = $_GET['depot_id'] ?? null;
        $limit = $_GET['limit'] ?? 10;
        
        $schedules = $this->schedule->getUpcomingSchedules($depotId, $limit);
        
        header('Content-Type: application/json');
        echo json_encode($schedules);
        exit();
    }
}