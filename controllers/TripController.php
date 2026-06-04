<?php
namespace Controllers;

use Classes\Trip;
use Classes\Auth;
use Classes\Audit;
use Config\Database;

class TripController {
    private $trip;
    private $auth;
    private $audit;
    
    public function __construct() {
        $this->trip = new Trip();
        $this->auth = new Auth();
        $this->audit = new Audit();
    }
    
    /**
     * List all trips (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $dateFilter = $_GET['date'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $busFilter = $_GET['bus'] ?? '';
        $driverFilter = $_GET['driver'] ?? '';
        $depotFilter = $_GET['depot'] ?? '';
        
        $filters = [];
        if ($dateFilter) $filters['date'] = $dateFilter;
        if ($statusFilter) $filters['status_id'] = $statusFilter;
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($driverFilter) $filters['driver_id'] = $driverFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $trips = $this->trip->getAll($filters);
        
        // Get filter data for dropdowns
        $db = Database::getInstance();
        $statuses = $this->trip->getStatuses();
        $buses = $db->select('buses', 'bus_id, registration_number');
        $drivers = $db->select('drivers', 'driver_id, driver_name');
        $depots = $db->select('depots', '*', "status = 'active'");
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include __DIR__ . '/../views/trips/index.php';
    }
    
    /**
     * View trip details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            $_SESSION['error'] = "Trip not found!";
            header("Location: index.php?controller=trip&action=index");
            exit();
        }
        
        include __DIR__ . '/../views/trips/view.php';
    }
    
    /**
     * Show update trip status form (Staff and Admin)
     */
    public function updateStatusForm() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            $_SESSION['error'] = "Trip not found!";
            header("Location: index.php?controller=trip&action=index");
            exit();
        }
        
        $statuses = $this->trip->getStatuses();
        
        include __DIR__ . '/../views/trips/update_status.php';
    }
    
    /**
     * Update trip status (Staff and Admin)
     */
    public function updateStatus() {
        $this->auth->requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=trip&action=index");
            exit();
        }
        
        $id = $_POST['trip_id'] ?? 0;
        $statusId = $_POST['status_id'] ?? 0;
        $delayReason = $_POST['delay_reason'] ?? null;
        $actualDeparture = $_POST['actual_departure_time'] ?? null;
        $actualArrival = $_POST['actual_arrival_time'] ?? null;
        
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            $_SESSION['error'] = "Trip not found!";
            header("Location: index.php?controller=trip&action=index");
            exit();
        }
        
        try {
            $this->trip->updateStatus($id, $statusId, $delayReason, $actualDeparture, $actualArrival, $_SESSION['user_id']);
            
            $statusName = $this->trip->getStatusName($statusId);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Updated trip status to: $statusName" . ($delayReason ? " - Reason: $delayReason" : "")
            );
            
            $_SESSION['success'] = "Trip status updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating trip status: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=trip&action=index");
        exit();
    }
    
    /**
     * Mark trip as on time (AJAX)
     */
    public function markOnTime() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->markAsOnTime($id, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Marked trip as on time"
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Mark trip as delayed (AJAX)
     */
    public function markDelayed() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $delayReason = $_GET['reason'] ?? '';
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->markAsDelayed($id, $delayReason, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Marked trip as delayed: $delayReason"
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Mark trip as completed (AJAX)
     */
    public function markCompleted() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $actualArrival = $_GET['actual_arrival'] ?? null;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->markAsCompleted($id, $actualArrival, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Marked trip as completed"
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Mark trip as cancelled (AJAX)
     */
    public function markCancelled() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->markAsCancelled($id, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Marked trip as cancelled"
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Start a trip (record departure time) (AJAX)
     */
    public function startTrip() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $actualDeparture = $_GET['actual_departure'] ?? null;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->startTrip($id, $actualDeparture, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Started trip at " . ($actualDeparture ?? date('H:i:s'))
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Complete a trip (record arrival time) (AJAX)
     */
    public function completeTrip() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $actualArrival = $_GET['actual_arrival'] ?? null;
        $trip = $this->trip->getById($id);
        
        if (!$trip) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Trip not found']);
            exit();
        }
        
        try {
            $this->trip->completeTrip($id, $actualArrival, $_SESSION['user_id']);
            
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'trips',
                $id,
                "Completed trip at " . ($actualArrival ?? date('H:i:s'))
            );
            
            echo json_encode(['success' => true]);
            
        } catch (\Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }
    
    /**
     * Live trip monitoring dashboard (Staff and Admin)
     */
    public function liveMonitoring() {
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
        
        $activeTrips = $this->trip->getActiveTrips($depotId);
        
        // Auto-refresh interval from settings
        $db = Database::getInstance();
        $refreshInterval = $db->selectOne('system_parameters', 'param_value', "param_key = 'auto_refresh_interval'");
        $refreshInterval = $refreshInterval ? $refreshInterval['param_value'] : 30;
        
        include __DIR__ . '/../views/trips/live_monitoring.php';
    }
    
    /**
     * Get live trip updates (AJAX)
     */
    public function apiGetLiveUpdates() {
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
        
        $activeTrips = $this->trip->getRealTimeUpdates($depotId);
        
        header('Content-Type: application/json');
        echo json_encode($activeTrips);
        exit();
    }
    
    /**
     * Trip history for a specific driver (Driver view)
     */
    public function myTrips() {
        $this->auth->requireRole('driver');
        
        $driverId = $_SESSION['user_id'];
        $trips = $this->trip->getTripsByDriver($driverId, 50);
        
        // Get upcoming schedules for this driver
        $scheduleObj = new \Classes\Schedule();
        $upcomingSchedules = $scheduleObj->getUpcomingSchedules(null, 10);
        // Filter for this driver
        $upcomingSchedules = array_filter($upcomingSchedules, function($s) use ($driverId) {
            return $s['driver_id'] == $driverId;
        });
        
        include __DIR__ . '/../views/trips/my_trips.php';
    }
    
    /**
     * Get trips by driver (AJAX)
     */
    public function apiGetTripsByDriver() {
        $this->auth->requireLogin();
        
        $driverId = $_GET['driver_id'] ?? 0;
        $limit = $_GET['limit'] ?? 20;
        
        if (!$driverId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Driver ID is required']);
            exit();
        }
        
        $trips = $this->trip->getTripsByDriver($driverId, $limit);
        
        header('Content-Type: application/json');
        echo json_encode($trips);
        exit();
    }
    
    /**
     * Get trips by bus (AJAX)
     */
    public function apiGetTripsByBus() {
        $this->auth->requireLogin();
        
        $busId = $_GET['bus_id'] ?? 0;
        $limit = $_GET['limit'] ?? 20;
        
        if (!$busId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Bus ID is required']);
            exit();
        }
        
        $trips = $this->trip->getTripsByBus($busId, $limit);
        
        header('Content-Type: application/json');
        echo json_encode($trips);
        exit();
    }
    
    /**
     * Get trip statistics (AJAX)
     */
    public function apiGetStatistics() {
        $this->auth->requireLogin();
        
        $depotId = $_GET['depot_id'] ?? null;
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        
        $statistics = $this->trip->getStatistics($depotId, $startDate, $endDate);
        
        header('Content-Type: application/json');
        echo json_encode($statistics);
        exit();
    }
    
    /**
     * Export trips to CSV (Admin only)
     */
    public function export() {
        $this->auth->requireRole('admin');
        
        $dateFilter = $_GET['date'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        $depotFilter = $_GET['depot'] ?? '';
        
        $filters = [];
        if ($dateFilter) $filters['date'] = $dateFilter;
        if ($statusFilter) $filters['status_id'] = $statusFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $trips = $this->trip->getAll($filters);
        
        $csv = $this->trip->exportToCSV($trips);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="trips_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        
        echo $csv;
        exit();
    }
    
    /**
     * Trip completion report (Admin only)
     */
    public function completionReport() {
        $this->auth->requireRole('admin');
        
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        $depotId = $_GET['depot'] ?? null;
        
        $statistics = $this->trip->getStatistics($depotId, $startDate, $endDate);
        $completionRate = $this->trip->getCompletionRate($startDate, $endDate, $depotId);
        $delayedCount = $this->trip->getDelayedTripsCount($startDate, $endDate, $depotId);
        
        include __DIR__ . '/../views/trips/completion_report.php';
    }
    
    /**
     * Get recent trips for dashboard (AJAX)
     */
    public function apiGetRecentTrips() {
        $this->auth->requireLogin();
        
        $limit = $_GET['limit'] ?? 10;
        $depotId = $_GET['depot_id'] ?? null;
        
        $recentTrips = $this->trip->getRecentTrips($limit, $depotId);
        
        header('Content-Type: application/json');
        echo json_encode($recentTrips);
        exit();
    }
}