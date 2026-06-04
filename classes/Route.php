<?php
namespace Classes;

use Config\Database;

class Route {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new route
     * @param array $data Route data (route_name, start_point, end_point, intermediate_stops, total_distance, service_type_id, estimated_duration, depot_id, priority, min_seat_capacity, max_seat_capacity)
     * @return int|false Last insert ID or false on failure
     */
    public function create($data) {
        // Set default values if not provided
        $data['priority'] = $data['priority'] ?? 'Medium';
        $data['min_seat_capacity'] = intval($data['min_seat_capacity'] ?? 20);
        $data['max_seat_capacity'] = intval($data['max_seat_capacity'] ?? 60);
        $data['is_active'] = $data['is_active'] ?? 1;
        
        // Validate capacity values
        if ($data['min_seat_capacity'] <= 0) $data['min_seat_capacity'] = 20;
        if ($data['max_seat_capacity'] <= 0) $data['max_seat_capacity'] = 60;
        if ($data['min_seat_capacity'] > $data['max_seat_capacity']) {
            $data['max_seat_capacity'] = $data['min_seat_capacity'];
        }
        
        return $this->db->insert('routes', $data);
    }
    
    /**
     * Update an existing route
     * @param int $id Route ID
     * @param array $data Route data to update
     * @return int Number of affected rows
     */
    public function update($id, $data) {
        // Validate capacity values if present
        if (isset($data['min_seat_capacity']) && $data['min_seat_capacity'] <= 0) {
            $data['min_seat_capacity'] = 20;
        }
        if (isset($data['max_seat_capacity']) && $data['max_seat_capacity'] <= 0) {
            $data['max_seat_capacity'] = 60;
        }
        if (isset($data['min_seat_capacity']) && isset($data['max_seat_capacity']) && 
            $data['min_seat_capacity'] > $data['max_seat_capacity']) {
            $data['max_seat_capacity'] = $data['min_seat_capacity'];
        }
        
        return $this->db->update('routes', $data, 'route_id = :id', [':id' => $id]);
    }
    
    /**
     * Soft delete a route (set is_active = 0)
     * @param int $id Route ID
     * @return int Number of affected rows
     */
    public function delete($id) {
        return $this->db->update('routes', ['is_active' => 0], 'route_id = :id', [':id' => $id]);
    }
    
    /**
     * Hard delete a route (permanently remove)
     * @param int $id Route ID
     * @return int Number of affected rows
     */
    public function hardDelete($id) {
        return $this->db->delete('routes', 'route_id = :id', [':id' => $id]);
    }
    
    /**
     * Get route by ID
     * @param int $id Route ID
     * @return array|null Route data or null if not found
     */
    public function getById($id) {
        $sql = "SELECT r.*, st.service_name, dep.depot_name
                FROM routes r
                JOIN service_types st ON r.service_type_id = st.service_type_id
                LEFT JOIN depots dep ON r.depot_id = dep.depot_id
                WHERE r.route_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all routes with optional filters
     * @param array $filters Optional filters (depot_id, service_type_id, is_active, priority)
     * @return array List of routes
     */
    public function getAll($filters = []) {
        $sql = "SELECT r.*, st.service_name, dep.depot_name
                FROM routes r
                JOIN service_types st ON r.service_type_id = st.service_type_id
                LEFT JOIN depots dep ON r.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['depot_id'])) {
            $sql .= " AND r.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        if (!empty($filters['service_type_id'])) {
            $sql .= " AND r.service_type_id = :service_type_id";
            $params[':service_type_id'] = $filters['service_type_id'];
        }
        if (isset($filters['is_active'])) {
            $sql .= " AND r.is_active = :is_active";
            $params[':is_active'] = $filters['is_active'];
        }
        if (!empty($filters['priority'])) {
            $sql .= " AND r.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }
        
        $sql .= " ORDER BY r.route_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get active routes only
     * @param int|null $depotId Optional depot filter
     * @return array List of active routes
     */
    public function getActiveRoutes($depotId = null) {
        $filters = ['is_active' => 1];
        if ($depotId) {
            $filters['depot_id'] = $depotId;
        }
        return $this->getAll($filters);
    }
    
    /**
     * Get routes by depot
     * @param int $depotId Depot ID
     * @return array List of routes in the depot
     */
    public function getRoutesByDepot($depotId) {
        return $this->getAll(['depot_id' => $depotId]);
    }
    
    /**
     * Get routes by service type
     * @param int $serviceTypeId Service type ID
     * @return array List of routes
     */
    public function getRoutesByServiceType($serviceTypeId) {
        return $this->getAll(['service_type_id' => $serviceTypeId]);
    }
    
    /**
     * Detect overlapping routes
     * @param int $routeId1 First route ID
     * @param int $routeId2 Second route ID
     * @return bool True if routes overlap
     */
    public function detectOverlap($routeId1, $routeId2) {
        try {
            $route1 = $this->getById($routeId1);
            $route2 = $this->getById($routeId2);
            
            if (!$route1 || !$route2) return false;
            
            // Simple overlap detection based on start and end points
            // In a real system, this would use more sophisticated logic
            $overlap = false;
            
            // Check if routes share common points
            $points1 = explode(',', $route1['intermediate_stops'] ?? '');
            array_unshift($points1, $route1['start_point']);
            $points1[] = $route1['end_point'];
            
            $points2 = explode(',', $route2['intermediate_stops'] ?? '');
            array_unshift($points2, $route2['start_point']);
            $points2[] = $route2['end_point'];
            
            foreach ($points1 as $p1) {
                foreach ($points2 as $p2) {
                    if (trim($p1) === trim($p2)) {
                        $overlap = true;
                        break 2;
                    }
                }
            }
            
            // Store overlap record
            if ($overlap) {
                $this->storeOverlap($routeId1, $routeId2);
            }
            
            return $overlap;
        } catch (\Exception $e) {
            // Error in overlap detection - return false
            return false;
        }
    }
    
    /**
     * Store route overlap record
     * @param int $routeId1 First route ID
     * @param int $routeId2 Second route ID
     */
    private function storeOverlap($routeId1, $routeId2) {
        try {
            // Check if overlap already exists
            $sql = "SELECT COUNT(*) FROM route_overlaps 
                    WHERE (route_id_1 = :r1 AND route_id_2 = :r2) 
                    OR (route_id_1 = :r2 AND route_id_2 = :r1)";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':r1' => $routeId1, ':r2' => $routeId2]);
            
            if ($stmt->fetchColumn() == 0) {
                $this->db->insert('route_overlaps', [
                    'route_id_1' => $routeId1,
                    'route_id_2' => $routeId2,
                    'detected_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Exception $e) {
            // Table doesn't exist or error occurred - silently ignore
        }
    }
    
    /**
     * Get all overlapping routes for a given route
     * @param int $routeId Route ID
     * @return array List of overlapping routes
     */
    public function getOverlappingRoutes($routeId) {
        try {
            $sql = "SELECT r.*, st.service_name, dep.depot_name
                    FROM route_overlaps ro
                    JOIN routes r ON (ro.route_id_1 = r.route_id OR ro.route_id_2 = r.route_id)
                    JOIN service_types st ON r.service_type_id = st.service_type_id
                    LEFT JOIN depots dep ON r.depot_id = dep.depot_id
                    WHERE (ro.route_id_1 = :id OR ro.route_id_2 = :id) 
                    AND r.route_id != :id
                    AND r.is_active = 1";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':id' => $routeId]);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            // Table doesn't exist - return empty array
            return [];
        }
    }
    
    /**
     * Check if a bus is suitable for a route based on capacity
     * @param int $routeId Route ID
     * @param int $busId Bus ID
     * @return array Suitability result with status and message
     */
    public function checkBusSuitability($routeId, $busId) {
        $route = $this->getById($routeId);
        $busObj = new Bus();
        $bus = $busObj->getById($busId);
        
        if (!$route || !$bus) {
            return ['suitable' => false, 'message' => 'Route or bus not found'];
        }
        
        $capacity = $bus['seating_capacity'];
        $minCapacity = $route['min_seat_capacity'];
        $maxCapacity = $route['max_seat_capacity'];
        
        if ($capacity < $minCapacity) {
            return [
                'suitable' => false, 
                'message' => "Bus capacity ($capacity) is below minimum required ($minCapacity) for this route"
            ];
        }
        
        if ($capacity > $maxCapacity) {
            return [
                'suitable' => false, 
                'message' => "Bus capacity ($capacity) exceeds maximum allowed ($maxCapacity) for this route. Consider using a smaller bus."
            ];
        }
        
        return [
            'suitable' => true, 
            'message' => "Bus is suitable for this route"
        ];
    }
    
    /**
     * Get vehicle suitability score for a route
     * @param int $routeId Route ID
     * @return array List of buses with suitability scores
     */
    public function getVehicleSuitabilityScores($routeId) {
        $route = $this->getById($routeId);
        if (!$route) return [];
        
        $busObj = new Bus();
        $buses = $busObj->getAvailableBuses();
        $results = [];
        
        foreach ($buses as $bus) {
            $capacity = $bus['seating_capacity'];
            $minCapacity = $route['min_seat_capacity'];
            $maxCapacity = $route['max_seat_capacity'];
            
            // Calculate suitability score (0-100)
            if ($capacity < $minCapacity) {
                $score = max(0, 50 - ($minCapacity - $capacity) * 5);
                $status = 'Under capacity';
            } elseif ($capacity > $maxCapacity) {
                $score = max(0, 50 - ($capacity - $maxCapacity) * 2);
                $status = 'Over capacity';
            } else {
                // Perfect match gives 100, deviation reduces score
                $optimal = ($minCapacity + $maxCapacity) / 2;
                $deviation = abs($capacity - $optimal);
                $score = max(60, 100 - $deviation * 2);
                $status = 'Suitable';
            }
            
            $results[] = [
                'bus_id' => $bus['bus_id'],
                'registration_number' => $bus['registration_number'],
                'seating_capacity' => $capacity,
                'suitability_score' => round($score, 2),
                'status' => $status,
                'message' => $this->getSuitabilityMessage($capacity, $minCapacity, $maxCapacity)
            ];
        }
        
        // Sort by score descending
        usort($results, function($a, $b) {
            return $b['suitability_score'] <=> $a['suitability_score'];
        });
        
        return $results;
    }
    
    /**
     * Get suitability message for a bus
     */
    private function getSuitabilityMessage($capacity, $minCapacity, $maxCapacity) {
        if ($capacity < $minCapacity) {
            return "Bus is too small for this route. Minimum capacity required: $minCapacity";
        }
        if ($capacity > $maxCapacity) {
            return "Bus is too large for this route. Maximum capacity allowed: $maxCapacity";
        }
        return "Bus capacity is within acceptable range";
    }
    
    /**
     * Get route statistics
     * @param int $routeId Route ID
     * @return array Statistics (total trips, completion rate, avg delay, etc.)
     */
    public function getRouteStatistics($routeId) {
        try {
            $stats = [];
            
            // Total schedules
            $sql = "SELECT COUNT(*) as count FROM schedules WHERE route_id = :route_id";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':route_id' => $routeId]);
            $stats['total_schedules'] = $stmt->fetch()['count'] ?? 0;
            
            // Completed trips
            $sql = "SELECT COUNT(*) as count FROM trips t 
                    JOIN schedules s ON t.schedule_id = s.schedule_id 
                    WHERE s.route_id = :route_id AND t.trip_status_id = 4";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':route_id' => $routeId]);
            $stats['completed_trips'] = $stmt->fetch()['count'] ?? 0;
            
            // Delayed trips
            $sql = "SELECT COUNT(*) as count FROM trips t 
                    JOIN schedules s ON t.schedule_id = s.schedule_id 
                    WHERE s.route_id = :route_id AND t.trip_status_id = 3";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':route_id' => $routeId]);
            $stats['delayed_trips'] = $stmt->fetch()['count'] ?? 0;
            
            // Completion rate
            $stats['completion_rate'] = $stats['total_schedules'] > 0 
                ? round($stats['completed_trips'] / $stats['total_schedules'] * 100, 2) 
                : 0;
            
            // Average delay (if any)
            $sql = "SELECT AVG(TIMESTAMPDIFF(MINUTE, s.departure_time, t.actual_departure_time)) as avg_delay
                    FROM trips t
                    JOIN schedules s ON t.schedule_id = s.schedule_id
                    WHERE s.route_id = :route_id AND t.actual_departure_time IS NOT NULL 
                    AND t.actual_departure_time > s.departure_time";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([':route_id' => $routeId]);
            $stats['avg_delay_minutes'] = round($stmt->fetch()['avg_delay'] ?? 0, 2);
            
            return $stats;
        } catch (\Exception $e) {
            // Return default stats if query fails
            return [
                'total_schedules' => 0,
                'completed_trips' => 0,
                'delayed_trips' => 0,
                'completion_rate' => 0,
                'avg_delay_minutes' => 0
            ];
        }
    }
    
    /**
     * Get route performance report
     * @param int|null $depotId Optional depot filter
     * @return array Performance data for all routes
     */
    public function getRoutePerformanceReport($depotId = null) {
        $sql = "SELECT r.route_id, r.route_name, r.total_distance, st.service_name,
                       COUNT(DISTINCT s.schedule_id) as total_schedules,
                       COUNT(DISTINCT CASE WHEN t.trip_status_id = 4 THEN t.trip_id END) as completed_trips,
                       COUNT(DISTINCT CASE WHEN t.trip_status_id = 3 THEN t.trip_id END) as delayed_trips
                FROM routes r
                JOIN service_types st ON r.service_type_id = st.service_type_id
                LEFT JOIN schedules s ON r.route_id = s.route_id
                LEFT JOIN trips t ON s.schedule_id = t.schedule_id
                WHERE r.is_active = 1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND r.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY r.route_id ORDER BY r.route_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $routes = $stmt->fetchAll();
        
        foreach ($routes as &$route) {
            $route['completion_rate'] = $route['total_schedules'] > 0 
                ? round($route['completed_trips'] / $route['total_schedules'] * 100, 2) 
                : 0;
        }
        
        return $routes;
    }
    
    /**
     * Export routes to CSV
     * @param array $routes List of routes
     * @return string CSV content
     */
    public function exportToCSV($routes) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['ID', 'Route Name', 'Start Point', 'End Point', 'Distance (km)', 'Service Type', 'Depot', 'Priority', 'Min Capacity', 'Max Capacity', 'Status']);
        
        foreach ($routes as $route) {
            fputcsv($output, [
                $route['route_id'],
                $route['route_name'],
                $route['start_point'],
                $route['end_point'],
                $route['total_distance'],
                $route['service_name'] ?? 'N/A',
                $route['depot_name'] ?? 'N/A',
                $route['priority'] ?? 'Medium',
                $route['min_seat_capacity'] ?? 20,
                $route['max_seat_capacity'] ?? 60,
                $route['is_active'] ? 'Active' : 'Inactive'
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
}