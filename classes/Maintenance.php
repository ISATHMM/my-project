<?php
namespace Classes;

use Config\Database;

class Maintenance {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Log a maintenance activity
     * @param array $data Maintenance data (bus_id, maintenance_date, maintenance_type_id, description, cost, next_maintenance_due, recorded_by)
     * @return int|false Last insert ID or false on failure
     */
    public function log($data) {
        // Validate data
        if (empty($data['bus_id']) || empty($data['maintenance_date']) || 
            empty($data['maintenance_type_id']) || empty($data['cost'])) {
            throw new \Exception("Please fill all required fields");
        }
        
        if ($data['cost'] <= 0) {
            throw new \Exception("Cost must be greater than 0");
        }
        
        // Auto-calculate next maintenance due if not provided
        if (empty($data['next_maintenance_due'])) {
            $data['next_maintenance_due'] = $this->calculateNextDueDate(
                $data['maintenance_date'], 
                $data['maintenance_type_id'], 
                $data['cost']
            );
        }
        
        // Insert maintenance record
        $maintenanceId = $this->db->insert('maintenance_logs', $data);
        
        // Update bus status to maintenance if it's a major repair
        $majorTypes = [2, 6]; // engine_repair, emergency_repair
        if (in_array($data['maintenance_type_id'], $majorTypes)) {
            $busObj = new Bus();
            $maintenanceStatusId = $this->getMaintenanceStatusId();
            if ($maintenanceStatusId) {
                $busObj->update($data['bus_id'], ['bus_status_id' => $maintenanceStatusId]);
            }
        }
        
        return $maintenanceId;
    }
    
    /**
     * Update maintenance record
     * @param int $id Maintenance ID
     * @param array $data Maintenance data to update
     * @return int Number of affected rows
     */
    public function update($id, $data) {
        // Validate data
        if (isset($data['cost']) && $data['cost'] <= 0) {
            throw new \Exception("Cost must be greater than 0");
        }
        
        // Auto-calculate next maintenance due if not provided and date/type changed
        if (empty($data['next_maintenance_due']) && 
            (isset($data['maintenance_date']) || isset($data['maintenance_type_id']))) {
            $current = $this->getById($id);
            $maintenanceDate = $data['maintenance_date'] ?? $current['maintenance_date'];
            $typeId = $data['maintenance_type_id'] ?? $current['maintenance_type_id'];
            $cost = $data['cost'] ?? $current['cost'];
            $data['next_maintenance_due'] = $this->calculateNextDueDate($maintenanceDate, $typeId, $cost);
        }
        
        return $this->db->update('maintenance_logs', $data, 'maintenance_id = :id', [':id' => $id]);
    }
    
    /**
     * Delete maintenance record
     * @param int $id Maintenance ID
     * @return int Number of affected rows
     */
    public function delete($id) {
        return $this->db->delete('maintenance_logs', 'maintenance_id = :id', [':id' => $id]);
    }
    
    /**
     * Get maintenance record by ID with all details
     * @param int $id Maintenance ID
     * @return array|null Maintenance data or null if not found
     */
    public function getById($id) {
        $sql = "SELECT m.*, b.registration_number, bt.type_name as bus_type, 
                       dep.depot_name, dep.depot_id,
                       mt.type_name as maintenance_type,
                       u.full_name as recorded_by_name
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                LEFT JOIN users u ON m.recorded_by = u.user_id
                WHERE m.maintenance_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all maintenance records with optional filters
     * @param array $filters Optional filters (date_from, date_to, bus_id, depot_id, type_id)
     * @return array List of maintenance records
     */
    public function getAll($filters = []) {
        $sql = "SELECT m.*, b.registration_number, bt.type_name as bus_type, 
                       dep.depot_name, mt.type_name as maintenance_type,
                       u.full_name as recorded_by_name
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                LEFT JOIN users u ON m.recorded_by = u.user_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND m.maintenance_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= " AND m.maintenance_date <= :date_to";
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
        if (!empty($filters['type_id'])) {
            $sql .= " AND m.maintenance_type_id = :type_id";
            $params[':type_id'] = $filters['type_id'];
        }
        
        $sql .= " ORDER BY m.maintenance_date DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get maintenance records by bus ID
     * @param int $busId Bus ID
     * @param int $limit Limit number of records
     * @return array List of maintenance records
     */
    public function getByBus($busId, $limit = 20) {
        $sql = "SELECT m.*, mt.type_name as maintenance_type, u.full_name as recorded_by_name
                FROM maintenance_logs m
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                LEFT JOIN users u ON m.recorded_by = u.user_id
                WHERE m.bus_id = :bus_id
                ORDER BY m.maintenance_date DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':bus_id', $busId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get maintenance records by date range
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array List of maintenance records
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
     * Get upcoming maintenance (due within next N days)
     * @param int $days Number of days to look ahead
     * @param int|null $depotId Optional depot filter
     * @return array List of upcoming maintenance
     */
    public function getUpcomingMaintenance($days = 7, $depotId = null) {
        $sql = "SELECT m.*, b.registration_number, bt.type_name as bus_type, 
                       dep.depot_name, mt.type_name as maintenance_type
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                WHERE m.next_maintenance_due IS NOT NULL 
                AND m.next_maintenance_due <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
                AND m.next_maintenance_due >= CURDATE()";
        $params = [':days' => $days];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " ORDER BY m.next_maintenance_due ASC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get overdue maintenance
     * @param int|null $depotId Optional depot filter
     * @return array List of overdue maintenance
     */
    public function getOverdueMaintenance($depotId = null) {
        $sql = "SELECT m.*, b.registration_number, bt.type_name as bus_type, 
                       dep.depot_name, mt.type_name as maintenance_type
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                WHERE m.next_maintenance_due IS NOT NULL 
                AND m.next_maintenance_due < CURDATE()";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " ORDER BY m.next_maintenance_due ASC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get maintenance summary
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Summary data
     */
    public function getSummary($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT 
                    COUNT(*) as total_maintenance,
                    SUM(cost) as total_cost,
                    AVG(cost) as avg_cost,
                    MIN(cost) as min_cost,
                    MAX(cost) as max_cost,
                    COUNT(CASE WHEN maintenance_type_id IN (1, 4) THEN 1 END) as routine_count,
                    COUNT(CASE WHEN maintenance_type_id IN (2, 3, 5, 6) THEN 1 END) as corrective_count,
                    ROUND(COUNT(CASE WHEN maintenance_type_id IN (1, 4) THEN 1 END) * 100.0 / COUNT(*), 2) as routine_percentage,
                    ROUND(COUNT(CASE WHEN maintenance_type_id IN (2, 3, 5, 6) THEN 1 END) * 100.0 / COUNT(*), 2) as corrective_percentage
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND m.maintenance_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND m.maintenance_date <= :end_date";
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
     * Get maintenance by type
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Maintenance by type
     */
    public function getByType($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT mt.maintenance_type_id, mt.type_name,
                       COUNT(*) as count,
                       SUM(m.cost) as total_cost,
                       AVG(m.cost) as avg_cost,
                       MIN(m.cost) as min_cost,
                       MAX(m.cost) as max_cost
                FROM maintenance_logs m
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                JOIN buses b ON m.bus_id = b.bus_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND m.maintenance_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND m.maintenance_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY mt.maintenance_type_id ORDER BY count DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get maintenance by bus
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Maintenance by bus
     */
    public function getByBusSummary($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT b.bus_id, b.registration_number, bt.type_name, dep.depot_name,
                       COUNT(m.maintenance_id) as maintenance_count,
                       SUM(m.cost) as total_cost,
                       AVG(m.cost) as avg_cost,
                       MIN(m.cost) as min_cost,
                       MAX(m.cost) as max_cost,
                       COUNT(CASE WHEN m.maintenance_type_id IN (1, 4) THEN 1 END) as routine_count,
                       COUNT(CASE WHEN m.maintenance_type_id IN (2, 3, 5, 6) THEN 1 END) as corrective_count
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if ($startDate) {
            $sql .= " AND m.maintenance_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND m.maintenance_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY b.bus_id ORDER BY total_cost DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get monthly maintenance trends
     * @param int $months Number of months to analyze
     * @param int|null $depotId Optional depot filter
     * @return array Monthly maintenance trends
     */
    public function getMonthlyTrends($months = 6, $depotId = null) {
        $sql = "SELECT 
                    DATE_FORMAT(m.maintenance_date, '%Y-%m') as month,
                    DATE_FORMAT(m.maintenance_date, '%M %Y') as month_name,
                    COUNT(*) as total_maintenance,
                    SUM(m.cost) as total_cost,
                    AVG(m.cost) as avg_cost,
                    COUNT(CASE WHEN m.maintenance_type_id IN (1, 4) THEN 1 END) as routine_count,
                    COUNT(CASE WHEN m.maintenance_type_id IN (2, 3, 5, 6) THEN 1 END) as corrective_count
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                WHERE m.maintenance_date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)";
        $params = [':months' => $months];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY DATE_FORMAT(m.maintenance_date, '%Y-%m')
                  ORDER BY month DESC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get high maintenance cost buses
     * @param int $limit Number of buses to return
     * @param int|null $depotId Optional depot filter
     * @return array List of high maintenance cost buses
     */
    public function getHighCostBuses($limit = 5, $depotId = null) {
        $buses = $this->getByBusSummary(null, null, $depotId);
        usort($buses, function($a, $b) {
            return $b['total_cost'] <=> $a['total_cost'];
        });
        return array_slice($buses, 0, $limit);
    }
    
    /**
     * Get maintenance recommendations
     * @param int|null $depotId Optional depot filter
     * @return array List of recommendations
     */
    public function getRecommendations($depotId = null) {
        $recommendations = [];
        
        // Check overdue maintenance
        $overdue = $this->getOverdueMaintenance($depotId);
        if (!empty($overdue)) {
            $recommendations[] = [
                'priority' => 'High',
                'title' => 'Overdue Maintenance',
                'message' => count($overdue) . ' maintenance tasks are overdue. Schedule immediate service.',
                'details' => $overdue
            ];
        }
        
        // Check upcoming maintenance
        $upcoming = $this->getUpcomingMaintenance(7, $depotId);
        if (!empty($upcoming)) {
            $recommendations[] = [
                'priority' => 'Medium',
                'title' => 'Upcoming Maintenance',
                'message' => count($upcoming) . ' maintenance tasks due within the next 7 days.',
                'details' => $upcoming
            ];
        }
        
        // Check corrective vs routine ratio
        $summary = $this->getSummary(null, null, $depotId);
        $correctivePercentage = $summary['corrective_percentage'] ?? 0;
        if ($correctivePercentage > 50) {
            $recommendations[] = [
                'priority' => 'High',
                'title' => 'High Corrective Maintenance',
                'message' => "Corrective maintenance is " . $correctivePercentage . "% of total. Increase preventive maintenance.",
                'details' => null
            ];
        }
        
        // Check high cost buses
        $highCostBuses = $this->getHighCostBuses(3, $depotId);
        if (!empty($highCostBuses)) {
            $busNames = array_column($highCostBuses, 'registration_number');
            $recommendations[] = [
                'priority' => 'Medium',
                'title' => 'High Maintenance Cost Buses',
                'message' => 'Buses with highest maintenance cost: ' . implode(', ', $busNames),
                'details' => $highCostBuses
            ];
        }
        
        // Check for buses needing immediate attention (overdue > 30 days)
        $severelyOverdue = array_filter($overdue, function($item) {
            $dueDate = strtotime($item['next_maintenance_due']);
            $daysOverdue = (time() - $dueDate) / 86400;
            return $daysOverdue > 30;
        });
        if (!empty($severelyOverdue)) {
            $recommendations[] = [
                'priority' => 'Critical',
                'title' => 'Severely Overdue Maintenance',
                'message' => count($severelyOverdue) . ' maintenance tasks are overdue by more than 30 days. Immediate action required!',
                'details' => $severelyOverdue
            ];
        }
        
        // Default recommendation
        if (empty($recommendations)) {
            $recommendations[] = [
                'priority' => 'Low',
                'title' => 'Maintenance Program Effective',
                'message' => 'No urgent maintenance issues. Continue regular scheduled maintenance.',
                'details' => null
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Get maintenance report
     * @param string|null $startDate Start date
     * @param string|null $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array Complete maintenance report
     */
    public function getMaintenanceReport($startDate = null, $endDate = null, $depotId = null) {
        $report = [];
        
        // Summary statistics
        $report['summary'] = $this->getSummary($startDate, $endDate, $depotId);
        
        // By type breakdown
        $report['by_type'] = $this->getByType($startDate, $endDate, $depotId);
        
        // By bus breakdown
        $report['by_bus'] = $this->getByBusSummary($startDate, $endDate, $depotId);
        
        // Monthly trends
        $report['monthly_trends'] = $this->getMonthlyTrends(6, $depotId);
        
        // Upcoming maintenance
        $report['upcoming_maintenance'] = $this->getUpcomingMaintenance(30, $depotId);
        
        // Overdue maintenance
        $report['overdue_maintenance'] = $this->getOverdueMaintenance($depotId);
        
        // Recommendations
        $report['recommendations'] = $this->getRecommendations($depotId);
        
        // Routine vs corrective ratio
        $total = $report['summary']['total_maintenance'] ?? 0;
        $report['routine_vs_corrective'] = [
            'routine' => $report['summary']['routine_count'] ?? 0,
            'corrective' => $report['summary']['corrective_count'] ?? 0,
            'routine_percentage' => $report['summary']['routine_percentage'] ?? 0,
            'corrective_percentage' => $report['summary']['corrective_percentage'] ?? 0,
            'ratio' => ($report['summary']['corrective_count'] ?? 0) > 0 
                ? round(($report['summary']['routine_count'] ?? 0) / ($report['summary']['corrective_count'] ?? 0), 2) 
                : 'N/A'
        ];
        
        return $report;
    }
    
    /**
     * Export maintenance records to CSV
     * @param array $records List of maintenance records
     * @return string CSV content
     */
    public function exportToCSV($records) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['ID', 'Date', 'Depot', 'Bus', 'Bus Type', 'Maintenance Type', 'Description', 'Cost (Rs)', 'Next Due', 'Recorded By']);
        
        foreach ($records as $record) {
            fputcsv($output, [
                $record['maintenance_id'],
                $record['maintenance_date'],
                $record['depot_name'] ?? 'N/A',
                $record['registration_number'],
                $record['bus_type'] ?? 'N/A',
                $record['maintenance_type'],
                substr($record['description'] ?? '', 0, 100),
                $record['cost'],
                $record['next_maintenance_due'] ?? 'N/A',
                $record['recorded_by_name'] ?? 'N/A'
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get maintenance types for dropdown
     * @return array List of maintenance types
     */
    public function getMaintenanceTypes() {
        return $this->db->select('maintenance_types', '*', '1=1 ORDER BY maintenance_type_id');
    }
    
    /**
     * Get maintenance status ID for bus (when bus is under maintenance)
     * @return int|null Maintenance status ID
     */
    private function getMaintenanceStatusId() {
        $status = $this->db->selectOne('bus_status', 'bus_status_id', "status_name = 'maintenance'");
        return $status ? $status['bus_status_id'] : 3;
    }
    
    /**
     * Get maintenance type name by ID
     * @param int $typeId Maintenance type ID
     * @return string|null Type name
     */
    public function getMaintenanceTypeName($typeId) {
        $type = $this->db->selectOne('maintenance_types', 'type_name', 'maintenance_type_id = :id', [':id' => $typeId]);
        return $type ? $type['type_name'] : null;
    }
    
    /**
     * Calculate next maintenance due date based on maintenance type
     * @param string $lastDate Last maintenance date (Y-m-d)
     * @param int $typeId Maintenance type ID
     * @param float|null $cost Optional cost for special calculations
     * @return string Next due date (Y-m-d)
     */
    public function calculateNextDueDate($lastDate, $typeId, $cost = null) {
        $intervals = [
            1 => '+30 days',   // routine_service
            2 => '+90 days',   // engine_repair
            3 => '+60 days',   // brake_repair
            4 => '+180 days',  // tyre_replacement
            5 => '+45 days',   // electrical_repair
            6 => '+7 days'     // emergency_repair
        ];
        
        // If cost is very high (> 50000), suggest earlier checkup
        if ($cost && $cost > 50000) {
            $interval = '+60 days';
        } else {
            $interval = $intervals[$typeId] ?? '+30 days';
        }
        
        return date('Y-m-d', strtotime($lastDate . ' ' . $interval));
    }
    
    /**
     * Get maintenance statistics for dashboard
     * @param int|null $depotId Optional depot filter
     * @return array Dashboard statistics
     */
    public function getDashboardStats($depotId = null) {
        $stats = [];
        
        // Total maintenance cost this month
        $sql = "SELECT SUM(cost) as total_cost, COUNT(*) as total_count
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                WHERE MONTH(m.maintenance_date) = MONTH(CURDATE()) 
                AND YEAR(m.maintenance_date) = YEAR(CURDATE())";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $currentMonth = $stmt->fetch();
        
        $stats['current_month_cost'] = $currentMonth['total_cost'] ?? 0;
        $stats['current_month_count'] = $currentMonth['total_count'] ?? 0;
        
        // Overdue count
        $stats['overdue_count'] = count($this->getOverdueMaintenance($depotId));
        
        // Upcoming count (next 7 days)
        $stats['upcoming_count'] = count($this->getUpcomingMaintenance(7, $depotId));
        
        // Average cost per maintenance
        $sql = "SELECT AVG(cost) as avg_cost FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id WHERE 1=1";
        $params = [];
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        $stats['avg_cost'] = round($stmt->fetch()['avg_cost'] ?? 0, 2);
        
        return $stats;
    }
}