<?php
namespace Controllers;

use Classes\Auth;
use Classes\Audit;
use Classes\Bus;
use Classes\Driver;
use Classes\Depot;
use Classes\Route;
use Classes\Schedule;
use Classes\Trip;
use Classes\Fuel;
use Classes\Maintenance;
use Classes\Report;
use Config\Database;

class DashboardController {
    private $auth;
    private $audit;
    private $db;
    private $bus;
    private $driver;
    private $depot;
    private $route;
    private $schedule;
    private $trip;
    private $fuel;
    private $maintenance;
    private $report;

    public function __construct() {
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
        $this->bus = new Bus();
        $this->driver = new Driver();
        $this->depot = new Depot();
        $this->route = new Route();
        $this->schedule = new Schedule();
        $this->trip = new Trip();
        $this->fuel = new Fuel();
        $this->maintenance = new Maintenance();
        $this->report = new Report();
    }

    /**
     * Public landing page (no login required)
     */
    public function landing() {
        // If already logged in, redirect to role-specific dashboard
        if ($this->auth->isLoggedIn()) {
            $role = $_SESSION['role'];
            switch($role) {
                case 'admin':
                    header("Location: index.php?controller=dashboard&action=admin");
                    exit();  // ← ADD THIS
                    break;
                case 'supervisor':
                    header("Location: index.php?controller=dashboard&action=supervisor");
                    exit();  // ← ADD THIS
                    break;
                case 'staff':
                    header("Location: index.php?controller=dashboard&action=staff");
                    exit();  // ← ADD THIS
                    break;
                case 'driver':
                    header("Location: index.php?controller=dashboard&action=driver");
                    exit();  // ← ADD THIS
                    break;
                default:
                    // Stay on landing page
            }
        }
        
        // Show public landing page
        include __DIR__ . '/../views/dashboard/landing.php';
    }

    /**
     * Main dashboard - redirects based on role (legacy support)
     */
    public function index() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        
        switch ($role) {
            case 'admin':
                $this->adminDashboard();
                break;
            case 'supervisor':
                $this->supervisorDashboard();
                break;
            case 'driver':
                $this->driverDashboard();
                break;
            case 'staff':
                $this->staffDashboard();
                break;
            default:
                $this->adminDashboard();
        }
    }

    /**
     * Admin Dashboard - Full system overview
     */
    public function adminDashboard() {
        $this->auth->requireRole('admin');
        
        // Get statistics
        $stats = $this->getAdminStatistics();
        
        // Get alerts
        $alerts = $this->getSystemAlerts();
        
        // Get recent trips
        $recentTrips = $this->trip->getRecentTrips(10);
        
        // Get upcoming schedules
        $upcomingSchedules = $this->schedule->getUpcomingSchedules(null, 10);
        
        // Get fuel efficiency trends
        $fuelTrends = $this->fuel->getMonthlyTrends(6);
        
        // Get maintenance summary
        $maintenanceSummary = $this->maintenance->getSummary(null, null, null);
        
        // Get utilization rates
        $utilization = $this->report->getUtilizationReport();
        
        // Get recent logins
        $recentLogins = $this->audit->getRecentLogins(10);
        
        // Get unread notifications count
        $unreadNotifications = $this->getUnreadNotificationsCount($_SESSION['user_id']);
        $unresolvedAlerts = $this->getUnresolvedAlertsCount($_SESSION['user_id']);
        
        // Log dashboard view
        $this->audit->logView($_SESSION['user_id'], 'dashboard_admin', null);
        
        include __DIR__ . '/../views/dashboard/admin.php';
    }

    /**
     * Supervisor Dashboard - Depot-specific overview
     */
    public function supervisorDashboard() {
        $this->auth->requireRole('supervisor');
        
        // Get supervisor's assigned depot
        $depotId = $this->getSupervisorDepotId();
        
        if (!$depotId) {
            $_SESSION['error'] = "You are not assigned to any depot!";
            header("Location: index.php?controller=auth&action=logout");
            exit();
        }
        
        $depot = $this->depot->getById($depotId);
        
        // Get depot statistics
        $stats = $this->getDepotStatistics($depotId);
        $stats['depot_name'] = $depot['depot_name'];
        
        // Get depot alerts
        $alerts = $this->getDepotAlerts($depotId);
        
        // Get recent trips for this depot
        $recentTrips = $this->trip->getRecentTrips(10, $depotId);
        
        // Get upcoming schedules for this depot
        $upcomingSchedules = $this->schedule->getUpcomingSchedules($depotId, 10);
        
        // Get buses in this depot
        $buses = $this->bus->getAll(['depot_id' => $depotId]);
        
        // Get drivers in this depot
        $drivers = $this->driver->getAll(['depot_id' => $depotId]);
        
        // Get active routes in this depot
        $routes = $this->route->getActiveRoutes($depotId);
        
        // Get fuel efficiency for depot
        $fuelEfficiency = $this->fuel->getEfficiencyRanking($depotId);
        
        // Get active trips today
        $activeTrips = $this->getDepotActiveTripsCount($depotId);
        $stats['active_trips'] = $activeTrips;
        
        // Get unread notifications
        $unreadNotifications = $this->getUnreadNotificationsCount($_SESSION['user_id']);
        
        // Log dashboard view
        $this->audit->logView($_SESSION['user_id'], 'dashboard_supervisor', null);
        
        include __DIR__ . '/../views/dashboard/supervisor.php';
    }

    /**
     * Driver Dashboard - Personal trip overview
     */
    public function driverDashboard() {
        $this->auth->requireRole('driver');
        
        $driverId = $_SESSION['user_id'];
        
        // Get driver details
        $driver = $this->driver->getById($driverId);
        
        // Get today's schedule
        $todaySchedules = $this->getDriverTodaySchedules($driverId);
        
        // Get upcoming schedules
        $upcomingSchedules = $this->driver->getUpcomingSchedules($driverId);
        
        // Get trip history
        $tripHistory = $this->driver->getTripHistory($driverId, 10);
        
        // Get statistics
        $stats = $this->getDriverStatistics($driverId);
        
        // Get current trip status (if any)
        $currentTrip = $this->getCurrentTrip($driverId);
        
        // Get notifications for driver
        $notifications = $this->getDriverNotificationsFromDB($driverId);
        
        // Log dashboard view
        $this->audit->logView($_SESSION['user_id'], 'dashboard_driver', null);
        
        include __DIR__ . '/../views/dashboard/driver.php';
    }

    /**
     * Staff Dashboard - Operational overview
     */
    public function staffDashboard() {
        $this->auth->requireRole('staff');
        
        // Get staff's assigned depot
        $depotId = $this->getStaffDepotId();
        
        // Get depot name
        $depotName = 'Not Assigned';
        if ($depotId) {
            $depot = $this->depot->getById($depotId);
            $depotName = $depot ? $depot['depot_name'] : 'Not Assigned';
        }
        
        // Get statistics
        $stats = $this->getStaffStatistics($depotId);
        $stats['depot_name'] = $depotName;
        
        // Get today's schedules
        $todaySchedules = $this->schedule->getSchedulesByDate(date('Y-m-d'), $depotId);
        
        // Get recent schedules
        $recentSchedules = $this->getRecentSchedules($depotId, 10);
        
        // Get pending tasks
        $pendingTasks = $this->getPendingTasks($depotId);
        
        // Get recent fuel logs
        $recentFuelLogs = $this->fuel->getAll(['depot_id' => $depotId], 10);
        
        // Get recent maintenance logs
        $recentMaintenance = $this->maintenance->getAll(['depot_id' => $depotId], 10);
        
        // Log dashboard view
        $this->audit->logView($_SESSION['user_id'], 'dashboard_staff', null);
        
        include __DIR__ . '/../views/dashboard/staff.php';
    }

    /**
     * Get admin statistics (enhanced from old code)
     */
    private function getAdminStatistics() {
        $stats = [];
        
        // Count totals (matches old dashboard_admin.php)
        $stats['total_users'] = count($this->db->select('users', 'user_id'));
        $stats['total_depots'] = count($this->depot->getActiveDepots());
        $stats['total_buses'] = count($this->bus->getAll());
        $stats['total_drivers'] = count($this->driver->getAll());
        
        // Trip statistics (matches old dashboard_admin.php)
        $stats['active_trips'] = $this->getActiveTripsCount();
        $stats['delayed_trips'] = $this->trip->getDelayedTripsCount();
        
        // Today's trip count
        $stats['total_trips_today'] = $this->getTodayTripCount();
        
        // Fuel statistics (last 30 days)
        $fuelSummary = $this->fuel->getSummary(null, null, null);
        $stats['fuel_liters_30d'] = $fuelSummary['total_liters'] ?? 0;
        $stats['fuel_cost_30d'] = $fuelSummary['total_cost'] ?? 0;
        
        // Maintenance statistics (last 30 days)
        $maintenanceSummary = $this->maintenance->getSummary(null, null, null);
        $stats['maintenance_cost_30d'] = $maintenanceSummary['total_cost'] ?? 0;
        $stats['maintenance_count_30d'] = $maintenanceSummary['total_maintenance'] ?? 0;
        
        // Trip completion rate
        $tripStats = $this->trip->getStatistics();
        $stats['completion_rate'] = $tripStats['completion_rate'] ?? 0;
        
        return $stats;
    }

    /**
     * Get depot statistics (enhanced from old dashboard_supervisor.php)
     */
    private function getDepotStatistics($depotId) {
        $stats = $this->depot->getStatistics($depotId);
        
        // Add additional stats from old code
        $stats['total_routes'] = count($this->route->getActiveRoutes($depotId));
        $stats['today_schedules'] = count($this->schedule->getSchedulesByDate(date('Y-m-d'), $depotId));
        $stats['available_buses'] = count($this->bus->getAvailableBuses());
        $stats['available_drivers'] = count($this->driver->getAvailableDrivers());
        
        // Fuel stats for depot
        $fuelSummary = $this->fuel->getSummary(null, null, $depotId);
        $stats['fuel_liters_30d'] = $fuelSummary['total_liters'] ?? 0;
        $stats['fuel_cost_30d'] = $fuelSummary['total_cost'] ?? 0;
        
        // Trip completion rate
        $completionRate = $this->trip->getCompletionRate(date('Y-m-01'), date('Y-m-t'), $depotId);
        $stats['completion_rate'] = $completionRate;
        
        return $stats;
    }

    /**
     * Get driver statistics (enhanced from old dashboard_driver.php)
     */
    private function getDriverStatistics($driverId) {
        $stats = [];
        
        // Trip counts
        $trips = $this->trip->getTripsByDriver($driverId, 1000);
        $stats['total_trips'] = count($trips);
        $stats['completed_trips'] = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 4));
        $stats['delayed_trips'] = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 3));
        $stats['on_time_trips'] = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 2));
        $stats['completion_rate'] = $stats['total_trips'] > 0 
            ? round(($stats['completed_trips'] / $stats['total_trips']) * 100, 2) 
            : 0;
        
        // Today's schedule count
        $stats['today_schedules'] = count($this->getDriverTodaySchedules($driverId));
        
        // Upcoming schedules
        $stats['upcoming_schedules'] = count($this->driver->getUpcomingSchedules($driverId));
        
        // Working hours
        $driver = $this->driver->getById($driverId);
        $stats['working_hours'] = $driver['working_hours'] ?? 0;
        
        return $stats;
    }

    /**
     * Get staff statistics (enhanced from old dashboard_staff.php)
     */
    private function getStaffStatistics($depotId) {
        $stats = [];
        
        if ($depotId) {
            $stats['total_routes'] = count($this->route->getActiveRoutes($depotId));
            $stats['total_buses'] = count($this->bus->getAll(['depot_id' => $depotId]));
            $stats['total_drivers'] = count($this->driver->getAll(['depot_id' => $depotId]));
            $stats['active_schedules'] = count($this->schedule->getSchedulesByDate(date('Y-m-d'), $depotId));
            $stats['total_trips_today'] = $this->getDepotTodayTripCount($depotId);
        } else {
            $stats['total_routes'] = 0;
            $stats['total_buses'] = 0;
            $stats['total_drivers'] = 0;
            $stats['active_schedules'] = 0;
            $stats['total_trips_today'] = 0;
        }
        
        return $stats;
    }

    /**
     * Get system alerts (matches old dashboard_admin.php alert concepts)
     */
    private function getSystemAlerts() {
        $alerts = [];
        
        // Check overdue maintenance
        $overdueMaintenance = $this->maintenance->getOverdueMaintenance();
        if (!empty($overdueMaintenance)) {
            $alerts[] = [
                'type' => 'danger',
                'icon' => 'exclamation-triangle',
                'title' => 'Overdue Maintenance',
                'message' => count($overdueMaintenance) . ' maintenance tasks are overdue.',
                'link' => 'index.php?controller=maintenance&action=index'
            ];
        }
        
        // Check delayed trips
        $delayedTrips = $this->trip->getDelayedTripsCount();
        if ($delayedTrips > 0) {
            $alerts[] = [
                'type' => 'warning',
                'icon' => 'clock',
                'title' => 'Delayed Trips',
                'message' => "$delayedTrips trips are currently delayed.",
                'link' => 'index.php?controller=trip&action=index&status=3'
            ];
        }
        
        return $alerts;
    }

    /**
     * Get depot alerts (matches old dashboard_supervisor.php)
     */
    private function getDepotAlerts($depotId) {
        $alerts = [];
        
        // Check overdue maintenance for this depot
        $overdueMaintenance = $this->maintenance->getOverdueMaintenance($depotId);
        if (!empty($overdueMaintenance)) {
            $alerts[] = [
                'type' => 'danger',
                'title' => 'Overdue Maintenance',
                'message' => count($overdueMaintenance) . ' tasks overdue'
            ];
        }
        
        return $alerts;
    }

    /**
     * Get driver's today schedules (matches old dashboard_driver.php)
     */
    private function getDriverTodaySchedules($driverId) {
        $schedules = $this->schedule->getSchedulesByDate(date('Y-m-d'));
        return array_filter($schedules, function($s) use ($driverId) {
            return $s['driver_id'] == $driverId;
        });
    }

    /**
     * Get driver's current trip (in progress)
     */
    private function getCurrentTrip($driverId) {
        $activeTrips = $this->trip->getActiveTrips();
        foreach ($activeTrips as $trip) {
            if ($trip['driver_id'] == $driverId) {
                return $trip;
            }
        }
        return null;
    }

    /**
     * Get driver notifications from database (matches old dashboard_driver.php)
     */
    private function getDriverNotificationsFromDB($driverId) {
        $sql = "SELECT n.*, nt.type_name, np.priority_name, ns.status_name
                FROM notifications n
                JOIN notification_types nt ON n.notification_type_id = nt.notification_type_id
                JOIN notification_priority np ON n.priority_id = np.priority_id
                JOIN notification_status ns ON n.status_id = ns.notification_status_id
                WHERE n.user_id = :user_id AND ns.status_name != 'resolved'
                ORDER BY n.created_at DESC
                LIMIT 5";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $driverId]);
        return $stmt->fetchAll();
    }

    /**
     * Get recent schedules for staff (matches old dashboard_staff.php)
     */
    private function getRecentSchedules($depotId, $limit = 10) {
        $sql = "SELECT s.*, r.route_name, b.registration_number, d.driver_name
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                WHERE 1=1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " ORDER BY s.schedule_date DESC, s.departure_time DESC LIMIT :limit";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get unread notifications count
     */
    private function getUnreadNotificationsCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND status_id = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get unresolved alerts count
     */
    private function getUnresolvedAlertsCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND status_id IN (1,2)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get active trips count
     */
    private function getActiveTripsCount() {
        $sql = "SELECT COUNT(*) as count FROM trips WHERE trip_status_id IN (1,2)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute();
        return $stmt->fetch()['count'];
    }

    /**
     * Get depot active trips count
     */
    private function getDepotActiveTripsCount($depotId) {
        $sql = "SELECT COUNT(*) as count 
                FROM trips t 
                JOIN schedules s ON t.schedule_id = s.schedule_id 
                WHERE s.depot_id = :depot_id AND t.trip_status_id IN (1,2)";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':depot_id' => $depotId]);
        return $stmt->fetch()['count'];
    }

    /**
     * Get today's trip count
     */
    private function getTodayTripCount() {
        $trips = $this->trip->getAll(['date' => date('Y-m-d')]);
        return count($trips);
    }

    /**
     * Get depot's today trip count
     */
    private function getDepotTodayTripCount($depotId) {
        $trips = $this->trip->getAll(['date' => date('Y-m-d'), 'depot_id' => $depotId]);
        return count($trips);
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

    /**
     * Get staff's depot ID
     */
    private function getStaffDepotId() {
        $sql = "SELECT depot_id FROM user_depot_assignments WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        $result = $stmt->fetch();
        return $result ? $result['depot_id'] : null;
    }

    /**
     * Get pending tasks for staff
     */
    private function getPendingTasks($depotId) {
        $tasks = [];
        
        // Upcoming maintenance (next 7 days)
        $upcomingMaintenance = $this->maintenance->getUpcomingMaintenance(7, $depotId);
        foreach ($upcomingMaintenance as $m) {
            $tasks[] = [
                'type' => 'maintenance',
                'title' => 'Maintenance Due',
                'description' => "Bus {$m['registration_number']} - {$m['maintenance_type']} due on {$m['next_maintenance_due']}",
                'priority' => 'medium',
                'link' => "index.php?controller=maintenance&action=view&id={$m['maintenance_id']}"
            ];
        }
        
        return $tasks;
    }

    // ==================== AJAX API METHODS ====================

    /**
     * Get chart data for dashboard (AJAX)
     */
    public function apiGetChartData() {
        $this->auth->requireLogin();
        
        $type = $_GET['type'] ?? 'trips';
        $depotId = $_GET['depot_id'] ?? null;
        
        $data = [];
        
        switch ($type) {
            case 'trips':
                $data = $this->getTripChartData($depotId);
                break;
            case 'fuel':
                $data = $this->fuel->getMonthlyTrends(6, $depotId);
                break;
            case 'maintenance':
                $data = $this->maintenance->getMonthlyTrends(6, $depotId);
                break;
            case 'utilization':
                $utilization = $this->report->getUtilizationReport($depotId);
                $data = [
                    'labels' => array_column($utilization['utilization_data'] ?? [], 'registration_number'),
                    'values' => array_column($utilization['utilization_data'] ?? [], 'utilization_rate')
                ];
                break;
            case 'efficiency':
                $ranking = $this->fuel->getEfficiencyRanking($depotId);
                $data = [
                    'labels' => array_column(array_slice($ranking, 0, 10), 'registration_number'),
                    'values' => array_column(array_slice($ranking, 0, 10), 'fuel_efficiency')
                ];
                break;
        }
        
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    /**
     * Get quick stats for dashboard widgets (AJAX)
     */
    public function apiGetQuickStats() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $depotId = $this->getSupervisorDepotId();
        } elseif ($role == 'staff') {
            $depotId = $this->getStaffDepotId();
        }
        
        $stats = [];
        
        if ($role == 'admin') {
            $stats = $this->getAdminStatistics();
        } elseif ($role == 'supervisor' && $depotId) {
            $stats = $this->getDepotStatistics($depotId);
            $stats['depot_name'] = $this->depot->getById($depotId)['depot_name'];
        } elseif ($role == 'driver') {
            $stats = $this->getDriverStatistics($_SESSION['user_id']);
        } elseif ($role == 'staff') {
            $stats = $this->getStaffStatistics($depotId);
        }
        
        // Add unread notifications count
        $stats['unread_notifications'] = $this->getUnreadNotificationsCount($_SESSION['user_id']);
        
        header('Content-Type: application/json');
        echo json_encode($stats);
        exit();
    }

    /**
     * Get notifications for dashboard (AJAX)
     */
    public function apiGetNotifications() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $depotId = $this->getSupervisorDepotId();
        }
        
        $notifications = [];
        
        if ($role == 'admin') {
            $notifications = $this->getSystemAlerts();
        } elseif ($role == 'supervisor' && $depotId) {
            $notifications = $this->getDepotAlerts($depotId);
        } elseif ($role == 'driver') {
            $notifications = $this->getDriverNotificationsFromDB($_SESSION['user_id']);
        }
        
        header('Content-Type: application/json');
        echo json_encode($notifications);
        exit();
    }

    /**
     * Get trip chart data
     */
    private function getTripChartData($depotId = null) {
        $data = ['labels' => [], 'completed' => [], 'delayed' => [], 'cancelled' => []];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $trips = $this->trip->getAll(['date' => $date, 'depot_id' => $depotId]);
            
            $completed = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 4));
            $delayed = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 3));
            $cancelled = count(array_filter($trips, fn($t) => $t['trip_status_id'] == 5));
            
            $data['labels'][] = date('M d', strtotime($date));
            $data['completed'][] = $completed;
            $data['delayed'][] = $delayed;
            $data['cancelled'][] = $cancelled;
        }
        
        return $data;
    }
}