<?php
namespace Controllers;

use Classes\Route;
use Classes\Auth;
use Classes\Audit;
use Classes\Validation;

class RouteController {
    private $route;
    private $auth;
    private $audit;
    
    public function __construct() {
        $this->route = new Route();
        $this->auth = new Auth();
        $this->audit = new Audit();
    }
    
    /**
     * List all routes (Admin only)
     */
    public function index() {
        $this->auth->requireRole('admin');
        
        $depotFilter = $_GET['depot'] ?? '';
        $serviceFilter = $_GET['service'] ?? '';
        $statusFilter = $_GET['status'] ?? '';
        
        $filters = [];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($serviceFilter) $filters['service_type_id'] = $serviceFilter;
        if ($statusFilter !== '') $filters['is_active'] = $statusFilter;
        
        $routes = $this->route->getAll($filters);
        
        // Get filter data for dropdowns
        $db = \Config\Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active'");
        $serviceTypes = $db->select('service_types', '*', '1=1');
        
        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);
        
        include dirname(__DIR__) . '/views/routes/index.php';
    }
    
    /**
     * Show create route form (Admin only)
     */
    public function create() {
        $this->auth->requireRole('admin');
        
        $db = \Config\Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active'");
        $serviceTypes = $db->select('service_types', '*', '1=1');
        
        $error = null;
        
        include dirname(__DIR__) . '/views/routes/create.php';
    }
    
    /**
     * Store new route (Admin only)
     */
    public function store() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        // Validate data
        $validation = Validation::validateRoute($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=route&action=create");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for insertion
        $routeData = [
            'route_name' => $data['route_name'],
            'start_point' => $data['start_point'],
            'end_point' => $data['end_point'],
            'intermediate_stops' => $data['intermediate_stops'] ?? '',
            'total_distance' => $data['total_distance'],
            'service_type_id' => $data['service_type_id'],
            'estimated_duration' => $data['estimated_duration'],
            'depot_id' => $data['depot_id'],
            'priority' => $data['priority'] ?? 'Medium',
            'min_seat_capacity' => $data['min_seat_capacity'] ?? 20,
            'max_seat_capacity' => $data['max_seat_capacity'] ?? 60,
            'is_active' => 1
        ];
        
        try {
            $routeId = $this->route->create($routeData);
            
            // Log the action
            $this->audit->logCreate(
                $_SESSION['user_id'],
                'routes',
                $routeId,
                "Created new route: {$data['route_name']} from {$data['start_point']} to {$data['end_point']}"
            );
            
            $_SESSION['success'] = "Route created successfully!";
            header("Location: index.php?controller=route&action=index");
            exit();
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error creating route: " . $e->getMessage();
            header("Location: index.php?controller=route&action=create");
            exit();
        }
    }
    
    /**
     * Show edit route form (Admin only)
     */
    public function edit() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $route = $this->route->getById($id);
        
        if (!$route) {
            $_SESSION['error'] = "Route not found!";
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        $db = \Config\Database::getInstance();
        $depots = $db->select('depots', '*', "status = 'active'");
        $serviceTypes = $db->select('service_types', '*', '1=1');
        
        $error = null;
        
        include dirname(__DIR__) . '/views/routes/edit.php';
    }
    
    /**
     * Update route (Admin only)
     */
    public function update() {
        $this->auth->requireRole('admin');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        $id = $_POST['route_id'] ?? 0;
        
        // Validate data
        $validation = Validation::validateRoute($_POST);
        
        if (!$validation['valid']) {
            $_SESSION['error'] = implode(', ', $validation['errors']);
            header("Location: index.php?controller=route&action=edit&id=$id");
            exit();
        }
        
        $data = $validation['data'];
        
        // Prepare data for update
        $routeData = [
            'route_name' => $data['route_name'],
            'start_point' => $data['start_point'],
            'end_point' => $data['end_point'],
            'intermediate_stops' => $data['intermediate_stops'] ?? '',
            'total_distance' => $data['total_distance'],
            'service_type_id' => $data['service_type_id'],
            'estimated_duration' => $data['estimated_duration'],
            'depot_id' => $data['depot_id'],
            'priority' => $data['priority'] ?? 'Medium',
            'min_seat_capacity' => $data['min_seat_capacity'] ?? 20,
            'max_seat_capacity' => $data['max_seat_capacity'] ?? 60,
            'is_active' => $data['is_active'] ?? 1
        ];
        
        try {
            $this->route->update($id, $routeData);
            
            // Log the action
            $this->audit->logUpdate(
                $_SESSION['user_id'],
                'routes',
                $id,
                "Updated route: {$data['route_name']}"
            );
            
            $_SESSION['success'] = "Route updated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error updating route: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=route&action=index");
        exit();
    }
    
    /**
     * Delete route (soft delete - set inactive) (Admin only)
     */
    public function delete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $route = $this->route->getById($id);
        
        if (!$route) {
            $_SESSION['error'] = "Route not found!";
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        try {
            $this->route->delete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'routes',
                $id,
                "Soft deleted route: {$route['route_name']}"
            );
            
            $_SESSION['success'] = "Route deactivated successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deactivating route: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=route&action=index");
        exit();
    }
    
    /**
     * Hard delete route (permanent) (Admin only)
     */
    public function hardDelete() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $route = $this->route->getById($id);
        
        if (!$route) {
            $_SESSION['error'] = "Route not found!";
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        try {
            $this->route->hardDelete($id);
            
            // Log the action
            $this->audit->logDelete(
                $_SESSION['user_id'],
                'routes',
                $id,
                "Permanently deleted route: {$route['route_name']}"
            );
            
            $_SESSION['success'] = "Route permanently deleted successfully!";
            
        } catch (\Exception $e) {
            $_SESSION['error'] = "Error deleting route: " . $e->getMessage();
        }
        
        header("Location: index.php?controller=route&action=index");
        exit();
    }
    
    /**
     * View route details (Admin only)
     */
    public function view() {
        $this->auth->requireRole('admin');
        
        $id = $_GET['id'] ?? 0;
        $route = $this->route->getById($id);
        
        if (!$route) {
            $_SESSION['error'] = "Route not found!";
            header("Location: index.php?controller=route&action=index");
            exit();
        }
        
        // Get overlapping routes
        $overlappingRoutes = $this->route->getOverlappingRoutes($id);
        
        // Get route statistics
        $statistics = $this->route->getRouteStatistics($id);
        
        // Get vehicle suitability scores
        $suitabilityScores = $this->route->getVehicleSuitabilityScores($id);
        
        include dirname(__DIR__) . '/views/routes/view.php';
    }
    
    /**
     * Show route map (Staff and Admin)
     */
    public function map() {
        $this->auth->requireLogin();
        
        $id = $_GET['id'] ?? 0;
        $route = null;
        
        if ($id) {
            $route = $this->route->getById($id);
        }
        
        // Get all routes for dropdown
        $db = \Config\Database::getInstance();
        $allRoutes = $db->select('routes', 'route_id, route_name', 'is_active = 1');
        
        include dirname(__DIR__) . '/views/routes/map.php';
    }
    
    /**
     * Check route overlap via API (AJAX)
     */
    public function apiCheckOverlap() {
        $this->auth->requireLogin();
        
        $routeId1 = $_GET['route_id_1'] ?? 0;
        $routeId2 = $_GET['route_id_2'] ?? 0;
        
        if (!$routeId1 || !$routeId2) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Both route IDs are required']);
            exit();
        }
        
        $overlap = $this->route->detectOverlap($routeId1, $routeId2);
        $overlappingRoutes = $this->route->getOverlappingRoutes($routeId1);
        
        header('Content-Type: application/json');
        echo json_encode([
            'overlap' => $overlap,
            'overlapping_routes' => $overlappingRoutes
        ]);
        exit();
    }
    
    /**
     * Get route suitability scores via API (AJAX)
     */
    public function apiGetSuitability() {
        $this->auth->requireLogin();
        
        $routeId = $_GET['route_id'] ?? 0;
        
        if (!$routeId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Route ID is required']);
            exit();
        }
        
        $scores = $this->route->getVehicleSuitabilityScores($routeId);
        
        header('Content-Type: application/json');
        echo json_encode($scores);
        exit();
    }
    
    /**
     * Get route statistics via API (AJAX)
     */
    public function apiGetStatistics() {
        $this->auth->requireLogin();
        
        $routeId = $_GET['route_id'] ?? 0;
        
        if (!$routeId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Route ID is required']);
            exit();
        }
        
        $statistics = $this->route->getRouteStatistics($routeId);
        
        header('Content-Type: application/json');
        echo json_encode($statistics);
        exit();
    }
    
    /**
     * Export routes to CSV (Admin only)
     */
    public function export() {
        $this->auth->requireRole('admin');
        
        $depotFilter = $_GET['depot'] ?? '';
        $serviceFilter = $_GET['service'] ?? '';
        
        $filters = [];
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        if ($serviceFilter) $filters['service_type_id'] = $serviceFilter;
        
        $routes = $this->route->getAll($filters);
        
        $csv = $this->route->exportToCSV($routes);
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="routes_' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        
        echo $csv;
        exit();
    }
    
    /**
     * Get routes for a specific depot (AJAX)
     */
    public function apiGetRoutesByDepot() {
        $this->auth->requireLogin();
        
        $depotId = $_GET['depot_id'] ?? 0;
        
        if (!$depotId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Depot ID is required']);
            exit();
        }
        
        $routes = $this->route->getRoutesByDepot($depotId);
        
        header('Content-Type: application/json');
        echo json_encode($routes);
        exit();
    }
    
    /**
     * Get route performance report (Admin only)
     */
    public function performanceReport() {
        $this->auth->requireRole('admin');
        
        $depotId = $_GET['depot'] ?? null;
        
        $report = $this->route->getRoutePerformanceReport($depotId);
        
        include dirname(__DIR__) . '/views/routes/performance_report.php';
    }
    
    /**
     * Get route details for map display via API (AJAX)
     */
    public function apiGetRouteDetails() {
        $this->auth->requireLogin();
        
        $routeId = $_GET['route_id'] ?? 0;
        
        if (!$routeId) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['error' => 'Route ID is required']);
            exit();
        }
        
        $route = $this->route->getById($routeId);
        
        if (!$route) {
            header('HTTP/1.0 404 Not Found');
            echo json_encode(['error' => 'Route not found']);
            exit();
        }
        
        // Parse intermediate stops
        $stops = [];
        if (!empty($route['intermediate_stops'])) {
            $stops = array_map('trim', explode(',', $route['intermediate_stops']));
        }
        
        // Build route waypoints: start -> stops -> end
        $waypoints = [];
        $waypoints[] = [
            'name' => $route['start_point'],
            'type' => 'start',
            'order' => 0
        ];
        
        foreach ($stops as $index => $stop) {
            if (!empty($stop)) {
                $waypoints[] = [
                    'name' => $stop,
                    'type' => 'stop',
                    'order' => $index + 1
                ];
            }
        }
        
        $waypoints[] = [
            'name' => $route['end_point'],
            'type' => 'end',
            'order' => count($waypoints)
        ];
        
        $routeData = [
            'route_id' => $route['route_id'],
            'route_name' => $route['route_name'],
            'start_point' => $route['start_point'],
            'end_point' => $route['end_point'],
            'intermediate_stops' => $stops,
            'waypoints' => $waypoints,
            'total_distance' => $route['total_distance'],
            'estimated_duration' => $route['estimated_duration'] ?? 0,
            'service_name' => $route['service_name'] ?? 'N/A',
            'depot_name' => $route['depot_name'] ?? 'N/A'
        ];
        
        header('Content-Type: application/json');
        echo json_encode($routeData);
        exit();
    }
}