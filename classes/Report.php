<?php
namespace Classes;

use Config\Database;

class Report {
    private $db;
    private $fuel;
    private $maintenance;
    private $trip;
    private $bus;
    private $driver;
    private $route;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->fuel = new Fuel();
        $this->maintenance = new Maintenance();
        $this->trip = new Trip();
        $this->bus = new Bus();
        $this->driver = new Driver();
        $this->route = new Route();
    }
    
    /**
     * Generate fuel consumption report
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Fuel report data
     */
    public function getFuelReport($startDate = null, $endDate = null, $depotId = null) {
        $report = [];
        
        // Get fuel records
        $filters = [];
        if ($startDate) $filters['date_from'] = $startDate;
        if ($endDate) $filters['date_to'] = $endDate;
        if ($depotId) $filters['depot_id'] = $depotId;
        
        $report['records'] = $this->fuel->getAll($filters);
        
        // Summary statistics
        $report['summary'] = $this->fuel->getSummary($startDate, $endDate, $depotId);
        
        // By depot breakdown
        $report['by_depot'] = $this->fuel->getByDepot($startDate, $endDate);
        
        // By bus breakdown
        $report['by_bus'] = $this->fuel->getByBusSummary($startDate, $endDate, $depotId);
        
        // Monthly trends
        $report['monthly_trends'] = $this->fuel->getMonthlyTrends(6, $depotId);
        
        // Inefficient buses
        $report['inefficient_buses'] = $this->fuel->getInefficientBuses(10, $depotId);
        
        // Efficiency ranking
        $report['efficiency_ranking'] = $this->fuel->getEfficiencyRanking($depotId);
        
        // Period info
        $report['period'] = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System'
        ];
        
        return $report;
    }
    
    /**
     * Generate maintenance report
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Maintenance report data
     */
    public function getMaintenanceReport($startDate = null, $endDate = null, $depotId = null) {
        $report = [];
        
        // Get maintenance records
        $filters = [];
        if ($startDate) $filters['date_from'] = $startDate;
        if ($endDate) $filters['date_to'] = $endDate;
        if ($depotId) $filters['depot_id'] = $depotId;
        
        $report['records'] = $this->maintenance->getAll($filters);
        
        // Summary statistics
        $report['summary'] = $this->maintenance->getSummary($startDate, $endDate, $depotId);
        
        // By type breakdown
        $report['by_type'] = $this->maintenance->getByType($startDate, $endDate, $depotId);
        
        // By bus breakdown
        $report['by_bus'] = $this->maintenance->getByBusSummary($startDate, $endDate, $depotId);
        
        // Monthly trends
        $report['monthly_trends'] = $this->maintenance->getMonthlyTrends(6, $depotId);
        
        // High cost buses
        $report['high_cost_buses'] = $this->maintenance->getHighCostBuses(5, $depotId);
        
        // Upcoming maintenance
        $report['upcoming_maintenance'] = $this->maintenance->getUpcomingMaintenance(30, $depotId);
        
        // Overdue maintenance
        $report['overdue_maintenance'] = $this->maintenance->getOverdueMaintenance($depotId);
        
        // Routine vs corrective
        $total = $report['summary']['total_maintenance'] ?? 0;
        $report['routine_vs_corrective'] = [
            'routine' => $report['summary']['routine_count'] ?? 0,
            'corrective' => $report['summary']['corrective_count'] ?? 0,
            'routine_percentage' => $report['summary']['routine_percentage'] ?? 0,
            'corrective_percentage' => $report['summary']['corrective_percentage'] ?? 0
        ];
        
        // Period info
        $report['period'] = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System'
        ];
        
        return $report;
    }
    
    /**
     * Generate eco-efficiency report
     * @param int|null $depotId Optional depot filter
     * @return array Eco-efficiency report data
     */
    public function getEcoReport($depotId = null) {
        $report = [];
        
        // Get eco-efficiency data
        $report['eco_data'] = $this->fuel->getEcoEfficiencyReport($depotId);
        
        // Fleet summary
        $report['fleet_summary'] = $this->fuel->getSummary(null, null, $depotId);
        
        // Efficiency ranking
        $report['efficiency_ranking'] = $this->fuel->getEfficiencyRanking($depotId);
        
        // Average fleet efficiency
        $efficiencies = array_filter(array_column($report['efficiency_ranking'], 'fuel_efficiency'));
        $report['average_fleet_efficiency'] = !empty($efficiencies) ? array_sum($efficiencies) / count($efficiencies) : 0;
        
        // Efficiency rating
        $avgEfficiency = $report['average_fleet_efficiency'];
        if ($avgEfficiency >= 6) {
            $report['efficiency_rating'] = 'Excellent';
            $report['rating_color'] = 'success';
            $report['rating_message'] = 'Your fleet is highly fuel efficient. Keep up the good work!';
        } elseif ($avgEfficiency >= 5) {
            $report['efficiency_rating'] = 'Good';
            $report['rating_color'] = 'info';
            $report['rating_message'] = 'Good fuel efficiency. There is still room for improvement.';
        } elseif ($avgEfficiency >= 4) {
            $report['efficiency_rating'] = 'Average';
            $report['rating_color'] = 'warning';
            $report['rating_message'] = 'Average fuel efficiency. Consider implementing efficiency measures.';
        } elseif ($avgEfficiency >= 3) {
            $report['efficiency_rating'] = 'Poor';
            $report['rating_color'] = 'danger';
            $report['rating_message'] = 'Poor fuel efficiency. Immediate action recommended.';
        } else {
            $report['efficiency_rating'] = 'Very Poor';
            $report['rating_color'] = 'danger';
            $report['rating_message'] = 'Very poor fuel efficiency. Urgent intervention needed.';
        }
        
        // Inefficient buses
        $report['inefficient_buses'] = $this->fuel->getInefficientBuses(10, $depotId);
        
        // Monthly trends
        $report['monthly_trends'] = $this->fuel->getMonthlyTrends(6, $depotId);
        
        // Recommendations
        $report['recommendations'] = $report['eco_data']['recommendations'] ?? $this->getEcoRecommendations($report);
        
        // Carbon footprint estimation (simplified)
        $totalLiters = $report['fleet_summary']['total_liters'] ?? 0;
        $report['carbon_footprint'] = [
            'total_liters' => $totalLiters,
            'estimated_co2_kg' => round($totalLiters * 2.68, 2), // 2.68 kg CO2 per liter diesel
            'estimated_cost' => $report['fleet_summary']['total_cost'] ?? 0
        ];
        
        // Period info
        $report['period'] = [
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System',
            'data_range' => 'Last 30 days'
        ];
        
        return $report;
    }
    
    /**
     * Generate trip completion report
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Trip completion report
     */
    public function getTripCompletionReport($startDate = null, $endDate = null, $depotId = null) {
        $report = [];
        
        // Trip statistics
        $report['statistics'] = $this->trip->getStatistics($depotId, $startDate, $endDate);
        
        // Completion rate
        $report['completion_rate'] = $this->trip->getCompletionRate($startDate, $endDate, $depotId);
        
        // Delayed trips count
        $report['delayed_trips'] = $this->trip->getDelayedTripsCount($startDate, $endDate, $depotId);
        
        // Recent trips
        $report['recent_trips'] = $this->trip->getRecentTrips(20, $depotId);
        
        // Active trips
        $report['active_trips'] = $this->trip->getActiveTrips($depotId);
        
        // Period info
        $report['period'] = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System'
        ];
        
        return $report;
    }
    
    /**
     * Generate route performance report
     * @param int|null $depotId Optional depot filter
     * @return array Route performance report
     */
    public function getRoutePerformanceReport($depotId = null) {
        $report = [];
        
        // Route performance data
        $report['routes'] = $this->route->getRoutePerformanceReport($depotId);
        
        // Total routes
        $report['total_routes'] = count($report['routes']);
        
        // Average completion rate
        $completionRates = array_column($report['routes'], 'completion_rate');
        $report['avg_completion_rate'] = !empty($completionRates) ? array_sum($completionRates) / count($completionRates) : 0;
        
        // Top performing routes (highest completion rate)
        $sortedRoutes = $report['routes'];
        usort($sortedRoutes, function($a, $b) {
            return $b['completion_rate'] <=> $a['completion_rate'];
        });
        $report['top_routes'] = array_slice($sortedRoutes, 0, 5);
        
        // Bottom performing routes (lowest completion rate)
        $report['bottom_routes'] = array_slice(array_reverse($sortedRoutes), 0, 5);
        
        // Period info
        $report['period'] = [
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System'
        ];
        
        return $report;
    }
    
    /**
     * Generate vehicle utilization report
     * @param int|null $depotId Optional depot filter
     * @return array Vehicle utilization report
     */
    public function getUtilizationReport($depotId = null) {
        $report = [];
        
        // Get all buses
        $filters = [];
        if ($depotId) $filters['depot_id'] = $depotId;
        $buses = $this->bus->getAll($filters);
        
        $utilizationData = [];
        foreach ($buses as $bus) {
            // Calculate utilization for last 30 days
            $schedules = $this->getBusSchedulesCount($bus['bus_id'], date('Y-m-d', strtotime('-30 days')), date('Y-m-d'));
            $utilizationRate = $schedules > 0 ? min(100, ($schedules / 30) * 100) : 0;
            
            $utilizationData[] = [
                'bus_id' => $bus['bus_id'],
                'registration_number' => $bus['registration_number'],
                'bus_type' => $bus['type_name'],
                'depot' => $bus['depot_name'],
                'schedules_30_days' => $schedules,
                'utilization_rate' => round($utilizationRate, 2),
                'status' => $this->getUtilizationStatus($utilizationRate)
            ];
        }
        
        // Sort by utilization rate
        usort($utilizationData, function($a, $b) {
            return $b['utilization_rate'] <=> $a['utilization_rate'];
        });
        
        $report['utilization_data'] = $utilizationData;
        
        // Summary
        $rates = array_column($utilizationData, 'utilization_rate');
        $report['summary'] = [
            'total_buses' => count($utilizationData),
            'avg_utilization' => !empty($rates) ? round(array_sum($rates) / count($rates), 2) : 0,
            'high_utilization_count' => count(array_filter($utilizationData, fn($b) => $b['utilization_rate'] >= 80)),
            'medium_utilization_count' => count(array_filter($utilizationData, fn($b) => $b['utilization_rate'] >= 50 && $b['utilization_rate'] < 80)),
            'low_utilization_count' => count(array_filter($utilizationData, fn($b) => $b['utilization_rate'] < 50))
        ];
        
        // Underutilized vehicles (below 50%)
        $report['underutilized_vehicles'] = array_filter($utilizationData, fn($b) => $b['utilization_rate'] < 50);
        
        // Overutilized vehicles (above 85%)
        $report['overutilized_vehicles'] = array_filter($utilizationData, fn($b) => $b['utilization_rate'] > 85);
        
        // Idle vehicles (no schedules in last 7 days)
        $report['idle_vehicles'] = $this->getIdleVehicles($depotId);
        
        // Period info
        $report['period'] = [
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['full_name'] ?? 'System',
            'analysis_period' => 'Last 30 days'
        ];
        
        return $report;
    }
    
    /**
     * Generate complete dashboard report (all metrics)
     * @param int|null $depotId Optional depot filter
     * @return array Complete dashboard data
     */
    public function getDashboardReport($depotId = null) {
        $report = [];
        
        // Trip statistics
        $report['trip_stats'] = $this->trip->getStatistics($depotId);
        $report['active_trips'] = $this->trip->getActiveTrips($depotId);
        
        // Fuel summary
        $report['fuel_summary'] = $this->fuel->getSummary(null, null, $depotId);
        
        // Maintenance summary
        $report['maintenance_summary'] = $this->maintenance->getSummary(null, null, $depotId);
        
        // Upcoming maintenance
        $report['upcoming_maintenance'] = $this->maintenance->getUpcomingMaintenance(7, $depotId);
        
        // Utilization report
        $report['utilization'] = $this->getUtilizationReport($depotId);
        
        // Route performance
        $report['route_performance'] = $this->getRoutePerformanceReport($depotId);
        
        // Eco summary
        $report['eco_summary'] = [
            'avg_efficiency' => $this->fuel->getEfficiencyRanking($depotId),
            'recommendations' => $this->getEcoRecommendations([])
        ];
        
        // Resource counts
        $report['resource_counts'] = $this->getResourceCounts($depotId);
        
        // Alerts
        $report['alerts'] = $this->getDashboardAlerts($depotId);
        
        $report['generated_at'] = date('Y-m-d H:i:s');
        
        return $report;
    }
    
    /**
     * Export report to CSV
     * @param array $data Report data
     * @param string $type Report type (fuel, maintenance, trip, etc.)
     * @return string CSV content
     */
    public function exportToCSV($data, $type) {
        switch ($type) {
            case 'fuel':
                return $this->fuel->exportToCSV($data['records'] ?? []);
            case 'maintenance':
                return $this->maintenance->exportToCSV($data['records'] ?? []);
            case 'trip':
                return $this->trip->exportToCSV($data['recent_trips'] ?? []);
            case 'route':
                return $this->route->exportToCSV($data['routes'] ?? []);
            default:
                return $this->exportGenericCSV($data);
        }
    }
    
    /**
     * Export generic data to CSV
     * @param array $data Data to export
     * @return string CSV content
     */
    private function exportGenericCSV($data) {
        if (empty($data)) return '';
        
        $output = fopen('php://temp', 'w');
        
        // Get headers from first item
        $firstItem = reset($data);
        if (is_array($firstItem)) {
            fputcsv($output, array_keys($firstItem));
            
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get bus schedules count for utilization calculation
     * @param int $busId Bus ID
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return int Number of schedules
     */
    private function getBusSchedulesCount($busId, $startDate, $endDate) {
        $sql = "SELECT COUNT(*) as count FROM schedules 
                WHERE bus_id = :bus_id 
                AND schedule_date BETWEEN :start_date AND :end_date";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([
            ':bus_id' => $busId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);
        return $stmt->fetch()['count'];
    }
    
    /**
     * Get utilization status based on rate
     * @param float $rate Utilization rate
     * @return string Status
     */
    private function getUtilizationStatus($rate) {
        if ($rate >= 80) return 'High';
        if ($rate >= 50) return 'Medium';
        return 'Low';
    }
    
    /**
     * Get idle vehicles (no schedules in last 7 days)
     * @param int|null $depotId Optional depot filter
     * @return array List of idle vehicles
     */
    private function getIdleVehicles($depotId = null) {
        $sql = "SELECT b.bus_id, b.registration_number, bt.type_name, dep.depot_name,
                       MAX(s.schedule_date) as last_schedule_date,
                       DATEDIFF(CURDATE(), MAX(s.schedule_date)) as days_idle
                FROM buses b
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                LEFT JOIN depots dep ON b.depot_id = dep.depot_id
                LEFT JOIN schedules s ON b.bus_id = s.bus_id
                WHERE b.bus_status_id = 1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY b.bus_id
                  HAVING last_schedule_date IS NULL OR days_idle >= 7";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get resource counts for dashboard
     * @param int|null $depotId Optional depot filter
     * @return array Resource counts
     */
    private function getResourceCounts($depotId = null) {
        $counts = [];
        
        // Buses count
        $sql = "SELECT COUNT(*) as count FROM buses WHERE 1=1";
        $params = [];
        if ($depotId) {
            $sql .= " AND depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $counts['total_buses'] = $stmt->fetch()['count'];
        
        // Drivers count
        $driverObj = new Driver();
        $drivers = $driverObj->getAll(['depot_id' => $depotId]);
        $counts['total_drivers'] = count($drivers);
        
        // Routes count
        $routes = $this->route->getActiveRoutes($depotId);
        $counts['active_routes'] = count($routes);
        
        // Depots count (only for admin)
        if (!$depotId) {
            $counts['total_depots'] = count($this->db->select('depots', '*', "status = 'active'"));
        }
        
        return $counts;
    }
    
    /**
     * Get dashboard alerts
     * @param int|null $depotId Optional depot filter
     * @return array Alerts
     */
    private function getDashboardAlerts($depotId = null) {
        $alerts = [];
        
        // Overdue maintenance
        $overdueMaintenance = $this->maintenance->getOverdueMaintenance($depotId);
        if (!empty($overdueMaintenance)) {
            $alerts[] = [
                'type' => 'danger',
                'title' => 'Overdue Maintenance',
                'message' => count($overdueMaintenance) . ' maintenance tasks are overdue.',
                'count' => count($overdueMaintenance)
            ];
        }
        
        // Upcoming maintenance (within 3 days)
        $upcomingMaintenance = $this->maintenance->getUpcomingMaintenance(3, $depotId);
        if (!empty($upcomingMaintenance)) {
            $alerts[] = [
                'type' => 'warning',
                'title' => 'Upcoming Maintenance',
                'message' => count($upcomingMaintenance) . ' maintenance tasks due within 3 days.',
                'count' => count($upcomingMaintenance)
            ];
        }
        
        // Underutilized vehicles
        $utilization = $this->getUtilizationReport($depotId);
        $underutilizedCount = count($utilization['underutilized_vehicles']);
        if ($underutilizedCount > 0) {
            $alerts[] = [
                'type' => 'warning',
                'title' => 'Underutilized Vehicles',
                'message' => $underutilizedCount . ' vehicles are underutilized (below 50%).',
                'count' => $underutilizedCount
            ];
        }
        
        // Idle vehicles
        $idleCount = count($utilization['idle_vehicles']);
        if ($idleCount > 0) {
            $alerts[] = [
                'type' => 'info',
                'title' => 'Idle Vehicles',
                'message' => $idleCount . ' vehicles have been idle for 7+ days.',
                'count' => $idleCount
            ];
        }
        
        return $alerts;
    }
    
    /**
     * Get eco-efficiency recommendations
     * @param array $report Report data
     * @return array Recommendations
     */
    private function getEcoRecommendations($report) {
        $recommendations = [];
        
        $recommendations[] = [
            'priority' => 'High',
            'title' => 'Regular Preventive Maintenance',
            'message' => 'Implement regular preventive maintenance to avoid costly corrective repairs and improve fuel efficiency.'
        ];
        
        $recommendations[] = [
            'priority' => 'High',
            'title' => 'Driver Training',
            'message' => 'Train drivers on fuel-efficient driving techniques such as smooth acceleration and deceleration.'
        ];
        
        $recommendations[] = [
            'priority' => 'Medium',
            'title' => 'Tire Pressure Monitoring',
            'message' => 'Monitor tire pressure regularly. Under-inflated tires increase fuel consumption by up to 3%.'
        ];
        
        $recommendations[] = [
            'priority' => 'Medium',
            'title' => 'Route Optimization',
            'message' => 'Optimize route planning to reduce distance and avoid traffic congestion.'
        ];
        
        $recommendations[] = [
            'priority' => 'Low',
            'title' => 'Alternative Fuels',
            'message' => 'Consider hybrid or electric buses for high-usage routes to reduce fuel costs.'
        ];
        
        $recommendations[] = [
            'priority' => 'Low',
            'title' => 'Monthly Tracking',
            'message' => 'Track and analyze fuel efficiency trends monthly to identify patterns and areas for improvement.'
        ];
        
        return $recommendations;
    }
}