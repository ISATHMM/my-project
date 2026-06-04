<?php
namespace Controllers;

use Classes\Report;
use Classes\Auth;
use Classes\Audit;
use Classes\Fuel;
use Classes\Maintenance;
use Classes\Trip;
use Classes\Route;
use Config\Database;

class ReportController {
    private $report;
    private $auth;
    private $audit;
    private $db;
    private $fuel;
    private $maintenance;
    private $trip;
    private $route;

    public function __construct() {
        $this->report = new Report();
        $this->auth = new Auth();
        $this->audit = new Audit();
        $this->db = Database::getInstance();
        $this->fuel = new Fuel();
        $this->maintenance = new Maintenance();
        $this->trip = new Trip();
        $this->route = new Route();
    }

    /**
     * Reports dashboard - Main report selection page
     */
    public function index() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        // Get summary statistics (Last 30 days)
        $fuelStats = $this->getFuelSummary(30, $depotId);
        $maintenanceStats = $this->getMaintenanceSummary(30, $depotId);
        
        include __DIR__ . '/../views/reports/index.php';
    }

    /**
     * Fuel Consumption Report
     */
    public function fuelReport() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $startDate = $_GET['date_from'] ?? date('Y-m-01');
        $endDate = $_GET['date_to'] ?? date('Y-m-t');
        $busFilter = $_GET['bus'] ?? '';
        $routeFilter = $_GET['route'] ?? '';
        $driverFilter = $_GET['driver'] ?? '';
        $depotFilter = $_GET['depot'] ?? ($depotId ?: '');
        
        // Get fuel records with filters
        $filters = [
            'date_from' => $startDate,
            'date_to' => $endDate
        ];
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($routeFilter) $filters['route_id'] = $routeFilter;
        if ($driverFilter) $filters['driver_id'] = $driverFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $fuelLogs = $this->fuel->getAll($filters);
        
        // Calculate totals
        $totalLiters = array_sum(array_column($fuelLogs, 'fuel_liters'));
        $totalCost = array_sum(array_column($fuelLogs, 'fuel_cost'));
        $avgCostPerLiter = $totalLiters > 0 ? $totalCost / $totalLiters : 0;
        
        // Get filter data for dropdowns
        $depots = $this->db->select('depots', '*', "status = 'active'");
        $buses = $this->db->select('buses', 'bus_id, registration_number');
        $routes = $this->db->select('routes', 'route_id, route_name', 'is_active = 1');
        $drivers = $this->db->select('drivers', 'driver_id, driver_name');
        
        // Log view action
        $this->audit->logView($_SESSION['user_id'], 'reports_fuel', null);
        
        // Use different view for supervisor
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/reports/supervisor_fuel.php';
        } else {
            include __DIR__ . '/../views/reports/fuel.php';
        }
    }

    /**
     * Maintenance Report
     */
    public function maintenanceReport() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $startDate = $_GET['date_from'] ?? date('Y-m-01');
        $endDate = $_GET['date_to'] ?? date('Y-m-t');
        $busFilter = $_GET['bus'] ?? '';
        $typeFilter = $_GET['type'] ?? '';
        $depotFilter = $_GET['depot'] ?? ($depotId ?: '');
        
        // Get maintenance records with filters
        $filters = [
            'date_from' => $startDate,
            'date_to' => $endDate
        ];
        if ($busFilter) $filters['bus_id'] = $busFilter;
        if ($typeFilter) $filters['type_id'] = $typeFilter;
        if ($depotFilter) $filters['depot_id'] = $depotFilter;
        
        $maintenanceLogs = $this->maintenance->getAll($filters);
        
        // Calculate summary
        $totalCost = 0;
        $routineCount = 0;
        $correctiveCount = 0;
        $routineTypes = [1, 4]; // routine_service, tyre_replacement
        $correctiveTypes = [2, 3, 5, 6]; // engine_repair, brake_repair, electrical_repair, emergency_repair
        
        foreach ($maintenanceLogs as $log) {
            $totalCost += $log['cost'];
            if (in_array($log['maintenance_type_id'], $routineTypes)) {
                $routineCount++;
            } else {
                $correctiveCount++;
            }
        }
        
        // Get filter data for dropdowns
        $depots = $this->db->select('depots', '*', "status = 'active'");
        $buses = $this->db->select('buses', 'bus_id, registration_number');
        $maintenanceTypes = $this->maintenance->getMaintenanceTypes();
        
        // Log view action
        $this->audit->logView($_SESSION['user_id'], 'reports_maintenance', null);
        
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/reports/supervisor_maintenance.php';
        } else {
            include __DIR__ . '/../views/reports/maintenance.php';
        }
    }

    /**
     * Eco-Efficiency Report (Fuel Efficiency + Maintenance)
     */
    public function ecoReport() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        // Get fuel efficiency by bus (Last 30 days)
        $efficiencyData = $this->getFuelEfficiencyData(30, $depotId);
        
        // Get inefficient buses (below 4 km/L)
        $inefficientBuses = array_filter($efficiencyData, function($bus) {
            return $bus['fuel_efficiency'] < 4 && $bus['fuel_efficiency'] > 0;
        });
        
        // Get upcoming maintenance (next 7 days)
        $upcomingMaintenance = $this->maintenance->getUpcomingMaintenance(7, $depotId);
        
        // Calculate overall eco score
        $avgEfficiency = count($efficiencyData) > 0 
            ? array_sum(array_column($efficiencyData, 'fuel_efficiency')) / count($efficiencyData) 
            : 0;
        
        // Get recommendations
        $recommendations = $this->getEcoRecommendations($avgEfficiency, count($inefficientBuses));
        
        // Log view action
        $this->audit->logView($_SESSION['user_id'], 'reports_eco', null);
        
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/reports/supervisor_eco.php';
        } else {
            include __DIR__ . '/../views/reports/eco.php';
        }
    }

    /**
     * Vehicle Utilization Report
     */
    public function utilizationReport() {
        $this->auth->requireLogin();
        
        $role = $_SESSION['role'];
        $depotId = null;
        
        if ($role == 'supervisor') {
            $stmt = $this->db->getConnection()->prepare("SELECT depot_id FROM user_depot_assignments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $depot = $stmt->fetch();
            $depotId = $depot ? $depot['depot_id'] : null;
        }
        
        $report = $this->report->getUtilizationReport($depotId);
        
        // Log view action
        $this->audit->logView($_SESSION['user_id'], 'reports_utilization', null);
        
        if ($role == 'supervisor') {
            include __DIR__ . '/../views/reports/supervisor_utilization.php';
        } else {
            include __DIR__ . '/../views/reports/utilization.php';
        }
    }

    /**
     * Export report to CSV
     */
    public function export() {
        $this->auth->requireLogin();
        
        $reportType = $_GET['type'] ?? 'fuel';
        $startDate = $_GET['date_from'] ?? date('Y-m-01');
        $endDate = $_GET['date_to'] ?? date('Y-m-t');
        $depotId = $_GET['depot'] ?? null;
        $busFilter = $_GET['bus'] ?? '';
        $routeFilter = $_GET['route'] ?? '';
        $driverFilter = $_GET['driver'] ?? '';
        $typeFilter = $_GET['type'] ?? '';
        
        $data = [];
        $filename = 'report_' . date('Y-m-d') . '.csv';
        
        switch ($reportType) {
            case 'fuel':
                $filters = ['date_from' => $startDate, 'date_to' => $endDate];
                if ($depotId) $filters['depot_id'] = $depotId;
                if ($busFilter) $filters['bus_id'] = $busFilter;
                if ($routeFilter) $filters['route_id'] = $routeFilter;
                if ($driverFilter) $filters['driver_id'] = $driverFilter;
                
                $data = $this->fuel->getAll($filters);
                $csv = $this->exportFuelToCSV($data, $startDate, $endDate);
                $filename = 'fuel_report_' . date('Y-m-d') . '.csv';
                break;
                
            case 'maintenance':
                $filters = ['date_from' => $startDate, 'date_to' => $endDate];
                if ($depotId) $filters['depot_id'] = $depotId;
                if ($busFilter) $filters['bus_id'] = $busFilter;
                if ($typeFilter) $filters['type_id'] = $typeFilter;
                
                $data = $this->maintenance->getAll($filters);
                $csv = $this->exportMaintenanceToCSV($data, $startDate, $endDate);
                $filename = 'maintenance_report_' . date('Y-m-d') . '.csv';
                break;
                
            case 'eco':
                $efficiencyData = $this->getFuelEfficiencyData(30, $depotId);
                $upcomingMaintenance = $this->maintenance->getUpcomingMaintenance(7, $depotId);
                $csv = $this->exportEcoToCSV($efficiencyData, $upcomingMaintenance);
                $filename = 'eco_report_' . date('Y-m-d') . '.csv';
                break;
                
            case 'utilization':
                $utilizationData = $this->report->getUtilizationReport($depotId);
                $csv = $this->exportUtilizationToCSV($utilizationData);
                $filename = 'utilization_report_' . date('Y-m-d') . '.csv';
                break;
                
            default:
                header('HTTP/1.1 400 Bad Request');
                echo 'Invalid report type specified.';
                exit();
        }
        
        // Log export action
        $this->audit->logExport(
            $_SESSION['user_id'],
            'reports',
            ucfirst($reportType) . ' report exported'
        );
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $csv;
        exit();
    }

    /**
     * Get fuel summary for dashboard
     */
    private function getFuelSummary($days = 30, $depotId = null) {
        $sql = "SELECT 
                    SUM(fuel_liters) as total_liters,
                    SUM(fuel_cost) as total_cost,
                    COUNT(*) as total_refuels,
                    AVG(fuel_cost / fuel_liters) as avg_cost_per_liter
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                WHERE f.fuel_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
        $params = [':days' => $days];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Get maintenance summary for dashboard
     */
    private function getMaintenanceSummary($days = 30, $depotId = null) {
        $sql = "SELECT 
                    COUNT(*) as total_maintenance,
                    SUM(cost) as total_cost,
                    COUNT(CASE WHEN maintenance_type_id IN (1,4) THEN 1 END) as routine_count,
                    COUNT(CASE WHEN maintenance_type_id IN (2,3,5,6) THEN 1 END) as corrective_count
                FROM maintenance_logs m
                JOIN buses b ON m.bus_id = b.bus_id
                WHERE m.maintenance_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
        $params = [':days' => $days];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Get fuel efficiency data for eco report
     */
    private function getFuelEfficiencyData($days = 30, $depotId = null) {
        $sql = "SELECT 
                    b.bus_id, b.registration_number, bt.type_name, dep.depot_name,
                    AVG(f.fuel_liters) as avg_fuel,
                    SUM(f.fuel_cost) as total_cost,
                    COUNT(f.fuel_log_id) as refuel_count,
                    MAX(f.odometer_reading) - MIN(f.odometer_reading) as total_distance,
                    CASE 
                        WHEN (MAX(f.odometer_reading) - MIN(f.odometer_reading)) > 0 
                        THEN (MAX(f.odometer_reading) - MIN(f.odometer_reading)) / SUM(f.fuel_liters)
                        ELSE 0
                    END as fuel_efficiency
                FROM fuel_logs f
                JOIN buses b ON f.bus_id = b.bus_id
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE f.fuel_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
        $params = [':days' => $days];
        
        if ($depotId) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " GROUP BY b.bus_id ORDER BY fuel_efficiency ASC";
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get eco recommendations
     */
    private function getEcoRecommendations($avgEfficiency, $inefficientCount) {
        $recommendations = [];
        
        if ($avgEfficiency < 4) {
            $recommendations[] = "⚠️ Fleet fuel efficiency is below 4 km/L. Implement driver training programs.";
        }
        
        if ($inefficientCount > 0) {
            $recommendations[] = "⚠️ $inefficientCount buses show high fuel consumption. Schedule maintenance checks.";
        }
        
        $recommendations[] = "✅ Implement regular preventive maintenance to avoid costly corrective repairs";
        $recommendations[] = "✅ Train drivers on fuel-efficient driving techniques";
        $recommendations[] = "✅ Monitor tire pressure regularly";
        $recommendations[] = "✅ Optimize route planning to reduce distance and fuel consumption";
        $recommendations[] = "✅ Consider fuel type alternatives (hybrid/electric) for high-usage routes";
        $recommendations[] = "✅ Track and analyze fuel efficiency trends monthly";
        
        return $recommendations;
    }

    /**
     * Export fuel report to CSV
     */
    private function exportFuelToCSV($data, $startDate, $endDate) {
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['FUEL CONSUMPTION REPORT']);
        fputcsv($output, ['Period:', $startDate . ' to ' . $endDate]);
        fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
        fputcsv($output, ['Generated By:', $_SESSION['full_name']]);
        fputcsv($output, []);
        
        fputcsv($output, ['Date', 'Depot', 'Bus', 'Bus Type', 'Route', 'Driver', 'Liters', 'Cost (Rs)', 'Odometer (km)']);
        
        foreach ($data as $row) {
            fputcsv($output, [
                $row['fuel_date'],
                $row['depot_name'] ?? 'N/A',
                $row['registration_number'],
                $row['bus_type'] ?? 'N/A',
                $row['route_name'] ?? 'N/A',
                $row['driver_name'] ?? 'N/A',
                $row['fuel_liters'],
                $row['fuel_cost'],
                $row['odometer_reading']
            ]);
        }
        
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Fuel (Liters)', array_sum(array_column($data, 'fuel_liters'))]);
        fputcsv($output, ['Total Cost (Rs)', array_sum(array_column($data, 'fuel_cost'))]);
        
        rewind($output);
        return stream_get_contents($output);
    }

    /**
     * Export maintenance report to CSV
     */
    private function exportMaintenanceToCSV($data, $startDate, $endDate) {
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['MAINTENANCE REPORT']);
        fputcsv($output, ['Period:', $startDate . ' to ' . $endDate]);
        fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
        fputcsv($output, ['Generated By:', $_SESSION['full_name']]);
        fputcsv($output, []);
        
        fputcsv($output, ['Date', 'Depot', 'Bus', 'Maintenance Type', 'Description', 'Cost (Rs)', 'Next Due']);
        
        $routineCount = 0;
        $correctiveCount = 0;
        $routineTypes = [1, 4];
        
        foreach ($data as $row) {
            if (in_array($row['maintenance_type_id'], $routineTypes)) {
                $routineCount++;
            } else {
                $correctiveCount++;
            }
            
            fputcsv($output, [
                $row['maintenance_date'],
                $row['depot_name'] ?? 'N/A',
                $row['registration_number'],
                $row['maintenance_type'],
                $row['description'],
                $row['cost'],
                $row['next_maintenance_due'] ?? 'N/A'
            ]);
        }
        
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Maintenance Cost', array_sum(array_column($data, 'cost'))]);
        fputcsv($output, ['Routine Maintenance', $routineCount]);
        fputcsv($output, ['Corrective Maintenance', $correctiveCount]);
        
        rewind($output);
        return stream_get_contents($output);
    }

    /**
     * Export eco report to CSV
     */
    private function exportEcoToCSV($efficiencyData, $upcomingMaintenance) {
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['ECO-EFFICIENCY & SUSTAINABILITY REPORT']);
        fputcsv($output, ['Report Generated:', date('Y-m-d H:i:s')]);
        fputcsv($output, ['Generated By:', $_SESSION['full_name']]);
        fputcsv($output, []);
        
        // Overall Score
        $avgEfficiency = count($efficiencyData) > 0 
            ? array_sum(array_column($efficiencyData, 'fuel_efficiency')) / count($efficiencyData) 
            : 0;
        
        fputcsv($output, ['OVERALL FLEET FUEL EFFICIENCY SCORE']);
        fputcsv($output, ['Fuel Efficiency (km/L)', number_format($avgEfficiency, 2)]);
        fputcsv($output, ['Status', $avgEfficiency >= 5 ? 'Excellent' : ($avgEfficiency >= 3 ? 'Average' : 'Poor')]);
        fputcsv($output, []);
        
        // Fuel Efficiency by Bus
        fputcsv($output, ['FUEL EFFICIENCY BY BUS (Last 30 Days)']);
        fputcsv($output, ['Bus', 'Type', 'Depot', 'Refuels', 'Avg Fuel (L)', 'Total Cost (Rs)', 'Fuel Efficiency (km/L)', 'Status']);
        
        foreach ($efficiencyData as $bus) {
            $status = $bus['fuel_efficiency'] >= 5 ? 'Efficient' : ($bus['fuel_efficiency'] >= 3 ? 'Moderate' : 'Inefficient');
            fputcsv($output, [
                $bus['registration_number'],
                ucfirst($bus['type_name']),
                $bus['depot_name'],
                $bus['refuel_count'],
                number_format($bus['avg_fuel'], 2),
                number_format($bus['total_cost'], 2),
                number_format($bus['fuel_efficiency'], 2),
                $status
            ]);
        }
        
        fputcsv($output, []);
        
        // Inefficient Buses
        $inefficientBuses = array_filter($efficiencyData, fn($b) => $b['fuel_efficiency'] < 4 && $b['fuel_efficiency'] > 0);
        if (!empty($inefficientBuses)) {
            fputcsv($output, ['HIGH FUEL CONSUMPTION BUSES (Below 4 km/L)']);
            fputcsv($output, ['Bus', 'Depot', 'Avg Fuel/Refuel (L)', 'Efficiency (km/L)', 'Recommendation']);
            foreach ($inefficientBuses as $bus) {
                fputcsv($output, [
                    $bus['registration_number'],
                    $bus['depot_name'],
                    number_format($bus['avg_fuel'], 2),
                    number_format($bus['fuel_efficiency'], 2),
                    'Schedule maintenance check, Check tire pressure, Review driver behavior'
                ]);
            }
            fputcsv($output, []);
        }
        
        // Upcoming Maintenance
        if (!empty($upcomingMaintenance)) {
            fputcsv($output, ['UPCOMING MAINTENANCE (Next 7 Days)']);
            fputcsv($output, ['Bus', 'Last Maintenance', 'Next Due', 'Type']);
            foreach ($upcomingMaintenance as $rec) {
                fputcsv($output, [
                    $rec['registration_number'],
                    date('d/m/Y', strtotime($rec['maintenance_date'])),
                    date('d/m/Y', strtotime($rec['next_maintenance_due'])),
                    ucfirst(str_replace('_', ' ', $rec['maintenance_type']))
                ]);
            }
            fputcsv($output, []);
        }
        
        // Recommendations
        fputcsv($output, ['COST-SAVING RECOMMENDATIONS']);
        $recommendations = $this->getEcoRecommendations($avgEfficiency, count($inefficientBuses));
        foreach ($recommendations as $rec) {
            fputcsv($output, [$rec]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }

    /**
     * Export utilization report to CSV
     */
    private function exportUtilizationToCSV($utilizationData) {
        $output = fopen('php://temp', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['VEHICLE UTILIZATION REPORT']);
        fputcsv($output, ['Report Generated:', date('Y-m-d H:i:s')]);
        fputcsv($output, ['Generated By:', $_SESSION['full_name']]);
        fputcsv($output, []);
        
        fputcsv($output, ['Bus', 'Type', 'Depot', 'Status', 'Schedules (30 days)', 'Utilization Rate (%)', 'Status Indicator']);
        
        foreach ($utilizationData['utilization_data'] ?? [] as $bus) {
            $indicator = $bus['utilization_rate'] < 50 ? 'Underutilized' : ($bus['utilization_rate'] > 90 ? 'Overutilized' : 'Optimal');
            fputcsv($output, [
                $bus['registration_number'],
                $bus['bus_type'],
                $bus['depot'],
                $bus['status'],
                $bus['schedules_30_days'],
                $bus['utilization_rate'],
                $indicator
            ]);
        }
        
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY']);
        fputcsv($output, ['Total Buses', $utilizationData['summary']['total_buses'] ?? 0]);
        fputcsv($output, ['Average Utilization (%)', $utilizationData['summary']['avg_utilization'] ?? 0]);
        fputcsv($output, ['Underutilized Buses (<50%)', $utilizationData['summary']['low_utilization_count'] ?? 0]);
        fputcsv($output, ['Overutilized Buses (>90%)', count($utilizationData['overutilized_vehicles'] ?? [])]);
        
        rewind($output);
        return stream_get_contents($output);
    }
}