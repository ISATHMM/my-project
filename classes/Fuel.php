<?php
namespace Classes;

use Config\Database;

class Fuel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Record fuel consumption
     * @param array $data Fuel data (bus_id, fuel_date, fuel_liters, fuel_cost, odometer_reading, recorded_by)
     * @return int|false Last insert ID or false on failure
     */
    public function record($data) {
        // Validate data
        if (empty($data['bus_id']) || empty($data['fuel_date']) || 
            empty($data['fuel_liters']) || empty($data['fuel_cost'])) {
            throw new \Exception("Please fill all required fields");
        }
        
        if ($data['fuel_liters'] <= 0) {
            throw new \Exception("Fuel liters must be greater than 0");
        }
        
        if ($data['fuel_cost'] <= 0) {
            throw new \Exception("Fuel cost must be greater than 0");
        }
        
        // Check if odometer reading is greater than previous
        if (!empty($data['odometer_reading']) && $data['odometer_reading'] > 0) {
            $lastReading = $this->getLastOdometerReading($data['bus_id']);
            if ($lastReading && $data['odometer_reading'] <= $lastReading) {
                throw new \Exception("Odometer reading must be greater than the previous reading (" . number_format($lastReading) . " km)");
            }
        }
        
        // Insert fuel record
        $fuelId = $this->db->insert('fuel_logs', $data);
        
        // Update bus mileage if odometer reading provided
        if (!empty($data['odometer_reading']) && $data['odometer_reading'] > 0) {
            $busObj = new Bus();
            $busObj->updateMileage($data['bus_id'], $data['odometer_reading']);
        }
        
        return $fuelId;
    }
    
    /**
     * Update fuel record
     * @param int $id Fuel log ID
     * @param array $data Fuel data to update
     * @return int Number of affected rows
     */
    public function update($id, $data) {
        // Validate data
        if (isset($data['fuel_liters']) && $data['fuel_liters'] <= 0) {
            throw new \Exception("Fuel liters must be greater than 0");
        }
        
        if (isset($data['fuel_cost']) && $data['fuel_cost'] <= 0) {
            throw new \Exception("Fuel cost must be greater than 0");
        }
        
        // Get current record to check bus_id for odometer validation
        $current = $this->getById($id);
        
        // Check odometer reading if being updated
        if (!empty($data['odometer_reading']) && $data['odometer_reading'] > 0) {
            $busId = $data['bus_id'] ?? $current['bus_id'];
            $lastReading = $this->getLastOdometerReading($busId, $id);
            if ($lastReading && $data['odometer_reading'] <= $lastReading) {
                throw new \Exception("Odometer reading must be greater than the previous reading (" . number_format($lastReading) . " km)");
            }
        }
        
        // Update fuel record
        $result = $this->db->update('fuel_logs', $data, 'fuel_log_id = :id', [':id' => $id]);
        
        // Update bus mileage if odometer reading provided
        if (!empty($data['odometer_reading']) && $data['odometer_reading'] > 0) {
            $busId = $data['bus_id'] ?? $current['bus_id'];
            $busObj = new Bus();
            $busObj->updateMileage($busId, $data['odometer_reading']);
        }
        
        return $result;
    }
    
    /**
     * Delete fuel record
     * @param int $id Fuel log ID
     * @return int Number of affected rows
     */
    public function delete($id) {
        return $this->db->delete('fuel_logs', 'fuel_log_id = :id', [':id' => $id]);
    }
    
    /**
     * Get fuel record by ID with all details
     * @param int $id Fuel log ID
     * @return array|null Fuel data or null if not found
     */
    public function getById($id) {
        $sql = "SELECT f.*, b.registration_number, b.bus_type_id, bt.type_name, 
                       b.seating_capacity, b.current_mileage,
                       dep.depot_name, dep.depot_id,
                       u.full_name as recorded_by_name, u.username as recorded_by_username
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                LEFT JOIN users u ON f.recorded_by = u.user_id
                WHERE f.fuel_log_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all fuel records with optional filters
     * @param array $filters Optional filters (date_from, date_to, bus_id, depot_id, route_id, driver_id)
     * @return array List of fuel records
     */
    public function getAll($filters = []) {
        $sql = "SELECT f.*, b.registration_number, bt.type_name, dep.depot_name,
                       r.route_name, d.driver_name,
                       u.full_name as recorded_by_name
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                LEFT JOIN schedules s ON b.bus_id = s.bus_id AND s.schedule_date = f.fuel_date
                LEFT JOIN routes r ON s.route_id = r.route_id
                LEFT JOIN drivers d ON s.driver_id = d.driver_id
                LEFT JOIN users u ON f.recorded_by = u.user_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND f.fuel_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND f.fuel_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['bus_id'])) {
            $sql .= " AND b.bus_id = :bus_id";
            $params[':bus_id'] = $filters['bus_id'];
        }
        if (!empty($filters['depot_id'])) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        if (!empty($filters['route_id'])) {
            $sql .= " AND r.route_id = :route_id";
            $params[':route_id'] = $filters['route_id'];
        }
        if (!empty($filters['driver_id'])) {
            $sql .= " AND d.driver_id = :driver_id";
            $params[':driver_id'] = $filters['driver_id'];
        }
        
        $sql .= " ORDER BY f.fuel_date DESC, f.created_at DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get fuel records by bus ID
     * @param int $busId Bus ID
     * @param int $limit Limit number of records
     * @return array List of fuel records
     */
    public function getByBus($busId, $limit = 20) {
        $sql = "SELECT f.*, u.full_name as recorded_by_name
                FROM fuel_logs f
                LEFT JOIN users u ON f.recorded_by = u.user_id
                WHERE f.bus_id = :bus_id
                ORDER BY f.fuel_date DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':bus_id', $busId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get fuel records by date range
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array List of fuel records
     */
    public function getByDateRange($startDate, $endDate, $depotId = null) {
        $filters = [
            'date_from' => $startDate,
            'date_to' => $endDate
        ];
        if ($depotId) {
            $filters['depot_id'] = $depotId;
        }
        return $this->getAll($filters);
    }
    
    /**
     * Get fuel consumption summary
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Summary data
     */
    public function getSummary($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT 
                    SUM(fuel_liters) as total_liters,
                    SUM(fuel_cost) as total_cost,
                    COUNT(*) as total_refuels,
                    AVG(fuel_liters) as avg_liters_per_refuel,
                    AVG(fuel_cost / fuel_liters) as avg_cost_per_liter
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND f.fuel_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND f.fuel_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Get fuel consumption by depot
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @return array Fuel consumption by depot
     */
    public function getByDepot($startDate = null, $endDate = null) {
        $sql = "SELECT dep.depot_id, dep.depot_name, 
                       SUM(f.fuel_liters) as total_liters, 
                       SUM(f.fuel_cost) as total_cost,
                       COUNT(*) as refuel_count,
                       AVG(f.fuel_cost / f.fuel_liters) as avg_cost_per_liter
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND f.fuel_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND f.fuel_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $sql .= " GROUP BY dep.depot_id ORDER BY total_liters DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get fuel consumption by bus
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Fuel consumption by bus
     */
    public function getByBusSummary($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT b.bus_id, b.registration_number, bt.type_name, dep.depot_name,
                       SUM(f.fuel_liters) as total_liters, 
                       SUM(f.fuel_cost) as total_cost,
                       COUNT(*) as refuel_count,
                       AVG(f.fuel_liters) as avg_liters_per_refuel
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND f.fuel_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND f.fuel_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY b.bus_id ORDER BY total_liters DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get monthly fuel trends
     * @param int $months Number of months to analyze
     * @param int|null $depotId Optional depot filter
     * @return array Monthly fuel trends
     */
    public function getMonthlyTrends($months = 6, $depotId = null) {
        $sql = "SELECT 
                    DATE_FORMAT(fuel_date, '%Y-%m') as month,
                    DATE_FORMAT(fuel_date, '%M %Y') as month_name,
                    SUM(fuel_liters) as total_liters,
                    SUM(fuel_cost) as total_cost,
                    COUNT(*) as refuel_count,
                    ROUND(SUM(fuel_cost) / SUM(fuel_liters), 2) as avg_cost_per_liter
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                WHERE fuel_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)";
        $params = [':months' => $months];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY DATE_FORMAT(fuel_date, '%Y-%m')
                  ORDER BY month DESC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get high fuel consumption buses (inefficient)
     * @param int $limit Number of buses to return
     * @param int|null $depotId Optional depot filter
     * @return array List of inefficient buses
     */
    public function getInefficientBuses($limit = 5, $depotId = null) {
        $sql = "SELECT b.bus_id, b.registration_number, bt.type_name, dep.depot_name,
                       COUNT(f.fuel_log_id) as refuel_count,
                       SUM(f.fuel_liters) as total_liters,
                       AVG(f.fuel_liters) as avg_liters_per_refuel,
                       AVG(f.fuel_cost / f.fuel_liters) as avg_cost_per_liter
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE f.fuel_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY b.bus_id
                  ORDER BY avg_liters_per_refuel DESC
                  LIMIT :limit";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Calculate fuel efficiency for a bus
     * @param int $busId Bus ID
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @return float|null Fuel efficiency in km/L or null if cannot calculate
     */
    public function calculateFuelEfficiency($busId, $startDate = null, $endDate = null) {
        $sql = "SELECT 
                    MIN(odometer_reading) as start_odometer,
                    MAX(odometer_reading) as end_odometer,
                    SUM(fuel_liters) as total_liters
                FROM fuel_logs
                WHERE bus_id = :bus_id";
        $params = [':bus_id' => $busId];
        
        if ($startDate) {
            $sql .= " AND fuel_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND fuel_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        if ($result && $result['start_odometer'] && $result['end_odometer'] && $result['total_liters'] > 0) {
            $distance = $result['end_odometer'] - $result['start_odometer'];
            if ($distance > 0) {
                return $distance / $result['total_liters'];
            }
        }
        
        return null;
    }
    
    /**
     * Get fuel efficiency ranking (best to worst)
     * @param int|null $depotId Optional depot filter
     * @return array Ranking of buses by fuel efficiency
     */
    public function getEfficiencyRanking($depotId = null) {
        $buses = $this->getByBusSummary(null, null, $depotId);
        $ranking = [];
        
        foreach ($buses as $bus) {
            $efficiency = $this->calculateFuelEfficiency($bus['bus_id']);
            $ranking[] = [
                'bus_id' => $bus['bus_id'],
                'registration_number' => $bus['registration_number'],
                'bus_type' => $bus['type_name'],
                'depot' => $bus['depot_name'],
                'total_liters' => $bus['total_liters'],
                'total_cost' => $bus['total_cost'],
                'refuel_count' => $bus['refuel_count'],
                'fuel_efficiency' => $efficiency,
                'efficiency_rating' => $this->getEfficiencyRating($efficiency)
            ];
        }
        
        // Sort by efficiency (highest first)
        usort($ranking, function($a, $b) {
            return ($b['fuel_efficiency'] ?? 0) <=> ($a['fuel_efficiency'] ?? 0);
        });
        
        return $ranking;
    }
    
    /**
     * Get efficiency rating based on km/L
     * @param float|null $efficiency Fuel efficiency
     * @return string Rating (Excellent, Good, Average, Poor, Very Poor)
     */
    private function getEfficiencyRating($efficiency) {
        if ($efficiency === null) return 'Insufficient Data';
        if ($efficiency >= 6) return 'Excellent';
        if ($efficiency >= 5) return 'Good';
        if ($efficiency >= 4) return 'Average';
        if ($efficiency >= 3) return 'Poor';
        return 'Very Poor';
    }
    
    /**
     * Get last odometer reading for a bus
     * @param int $busId Bus ID
     * @param int|null $excludeId Fuel log ID to exclude (for updates)
     * @return float|null Last odometer reading
     */
    public function getLastOdometerReading($busId, $excludeId = null) {
        $sql = "SELECT odometer_reading FROM fuel_logs 
                WHERE bus_id = :bus_id AND odometer_reading > 0";
        $params = [':bus_id' => $busId];
        
        if ($excludeId) {
            $sql .= " AND fuel_log_id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $sql .= " ORDER BY fuel_date DESC, fuel_log_id DESC LIMIT 1";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ? $result['odometer_reading'] : null;
    }
    
    /**
     * Get eco-efficiency report
     * @param int|null $depotId Optional depot filter
     * @return array Eco-efficiency data
     */
    public function getEcoEfficiencyReport($depotId = null) {
        $report = [];
        
        // Overall fleet efficiency
        $summary = $this->getSummary(null, null, $depotId);
        $report['fleet_summary'] = $summary;
        
        // Average fleet efficiency
        $ranking = $this->getEfficiencyRanking($depotId);
        $efficiencies = array_filter(array_column($ranking, 'fuel_efficiency'));
        $report['average_fleet_efficiency'] = !empty($efficiencies) ? array_sum($efficiencies) / count($efficiencies) : 0;
        
        // Inefficient buses
        $report['inefficient_buses'] = $this->getInefficientBuses(10, $depotId);
        
        // Monthly trends
        $report['monthly_trends'] = $this->getMonthlyTrends(6, $depotId);
        
        // Recommendations
        $report['recommendations'] = $this->getRecommendations($report);
        
        return $report;
    }
    
    /**
     * Generate cost-saving recommendations based on fuel data
     * @param array $report Eco-efficiency report data
     * @return array List of recommendations
     */
    private function getRecommendations($report) {
        $recommendations = [];
        
        // Check average efficiency
        if ($report['average_fleet_efficiency'] < 4) {
            $recommendations[] = [
                'priority' => 'High',
                'title' => 'Poor Fleet Fuel Efficiency',
                'message' => 'Overall fleet efficiency is below 4 km/L. Implement driver training programs on fuel-efficient driving techniques.'
            ];
        }
        
        // Check inefficient buses
        if (!empty($report['inefficient_buses'])) {
            $recommendations[] = [
                'priority' => 'High',
                'title' => 'High Fuel Consumption Buses',
                'message' => count($report['inefficient_buses']) . ' buses show high fuel consumption. Schedule maintenance checks and review tire pressure.'
            ];
        }
        
        // Check monthly trends
        if (!empty($report['monthly_trends']) && count($report['monthly_trends']) >= 2) {
            $latest = $report['monthly_trends'][0]['total_liters'] ?? 0;
            $previous = $report['monthly_trends'][1]['total_liters'] ?? 0;
            if ($latest > $previous && $previous > 0) {
                $increase = (($latest - $previous) / $previous) * 100;
                if ($increase > 10) {
                    $recommendations[] = [
                        'priority' => 'Medium',
                        'title' => 'Increasing Fuel Consumption',
                        'message' => "Fuel consumption increased by " . round($increase, 1) . "% compared to last month. Investigate causes."
                    ];
                }
            }
        }
        
        // Default recommendations if no issues found
        if (empty($recommendations)) {
            $recommendations[] = [
                'priority' => 'Low',
                'title' => 'Maintain Current Performance',
                'message' => 'Fuel efficiency is good. Continue regular maintenance and driver training.'
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Export fuel records to CSV
     * @param array $records List of fuel records
     * @return string CSV content
     */
    public function exportToCSV($records) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['ID', 'Date', 'Depot', 'Bus', 'Bus Type', 'Route', 'Driver', 'Liters', 'Cost (Rs)', 'Odometer (km)', 'Recorded By']);
        
        foreach ($records as $record) {
            fputcsv($output, [
                $record['fuel_log_id'],
                $record['fuel_date'],
                $record['depot_name'] ?? 'N/A',
                $record['registration_number'],
                $record['type_name'] ?? 'N/A',
                $record['route_name'] ?? 'N/A',
                $record['driver_name'] ?? 'N/A',
                $record['fuel_liters'],
                $record['fuel_cost'],
                $record['odometer_reading'],
                $record['recorded_by_name'] ?? 'N/A'
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get fuel types for dropdown
     * @return array List of fuel types
     */
    public function getFuelTypes() {
        return $this->db->select('fuel_types', '*', '1=1');
    }
}