<?php
namespace Classes;

use Config\Database;

class Trip {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a trip from a schedule
     * @param int $scheduleId Schedule ID
     * @return int|false Last insert ID or false on failure
     */
    public function createFromSchedule($scheduleId) {
        $data = [
            'schedule_id' => $scheduleId,
            'trip_status_id' => 1 // 1 = scheduled
        ];
        return $this->db->insert('trips', $data);
    }
    
    /**
     * Update trip status
     * @param int $tripId Trip ID
     * @param int $statusId Status ID (1=scheduled, 2=on_time, 3=delayed, 4=completed, 5=cancelled)
     * @param string|null $delayReason Reason for delay (if status is delayed)
     * @param string|null $actualDeparture Actual departure time
     * @param string|null $actualArrival Actual arrival time
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function updateStatus($tripId, $statusId, $delayReason = null, $actualDeparture = null, $actualArrival = null, $updatedBy = null) {
        $data = ['trip_status_id' => $statusId];
        
        if ($delayReason !== null) {
            $data['delay_reason'] = $delayReason;
        }
        if ($actualDeparture !== null) {
            $data['actual_departure_time'] = $actualDeparture;
        }
        if ($actualArrival !== null) {
            $data['actual_arrival_time'] = $actualArrival;
        }
        if ($updatedBy !== null) {
            $data['updated_by'] = $updatedBy;
        }
        
        return $this->db->update('trips', $data, 'trip_id = :id', [':id' => $tripId]);
    }
    
    /**
     * Mark trip as on time
     * @param int $tripId Trip ID
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function markAsOnTime($tripId, $updatedBy = null) {
        return $this->updateStatus($tripId, 2, null, null, null, $updatedBy);
    }
    
    /**
     * Mark trip as delayed
     * @param int $tripId Trip ID
     * @param string $delayReason Reason for delay
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function markAsDelayed($tripId, $delayReason, $updatedBy = null) {
        return $this->updateStatus($tripId, 3, $delayReason, null, null, $updatedBy);
    }
    
    /**
     * Mark trip as completed
     * @param int $tripId Trip ID
     * @param string|null $actualArrival Actual arrival time
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function markAsCompleted($tripId, $actualArrival = null, $updatedBy = null) {
        return $this->updateStatus($tripId, 4, null, null, $actualArrival, $updatedBy);
    }
    
    /**
     * Mark trip as cancelled
     * @param int $tripId Trip ID
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function markAsCancelled($tripId, $updatedBy = null) {
        return $this->updateStatus($tripId, 5, null, null, null, $updatedBy);
    }
    
    /**
     * Start a trip (record actual departure time)
     * @param int $tripId Trip ID
     * @param string|null $actualDeparture Actual departure time (defaults to now)
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function startTrip($tripId, $actualDeparture = null, $updatedBy = null) {
        if ($actualDeparture === null) {
            $actualDeparture = date('H:i:s');
        }
        return $this->updateStatus($tripId, 2, null, $actualDeparture, null, $updatedBy);
    }
    
    /**
     * Complete a trip (record actual arrival time)
     * @param int $tripId Trip ID
     * @param string|null $actualArrival Actual arrival time (defaults to now)
     * @param int $updatedBy User ID who updated
     * @return int Number of affected rows
     */
    public function completeTrip($tripId, $actualArrival = null, $updatedBy = null) {
        if ($actualArrival === null) {
            $actualArrival = date('H:i:s');
        }
        return $this->updateStatus($tripId, 4, null, null, $actualArrival, $updatedBy);
    }
    
    /**
     * Get trip by ID with all related details
     * @param int $tripId Trip ID
     * @return array|null Trip data or null if not found
     */
    public function getById($tripId) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                       r.route_id, r.route_name, r.start_point, r.end_point, r.total_distance,
                       b.bus_id, b.registration_number, b.seating_capacity,
                       d.driver_id, d.driver_name, d.license_number,
                       ts.status_name as trip_status,
                       dep.depot_name,
                       u.full_name as updated_by_name
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
                LEFT JOIN users u ON t.updated_by = u.user_id
                WHERE t.trip_id = :trip_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':trip_id' => $tripId]);
        return $stmt->fetch();
    }
    
    /**
     * Get trip by schedule ID
     * @param int $scheduleId Schedule ID
     * @return array|null Trip data or null if not found
     */
    public function getByScheduleId($scheduleId) {
        $sql = "SELECT t.*, ts.status_name as trip_status
                FROM trips t
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                WHERE t.schedule_id = :schedule_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':schedule_id' => $scheduleId]);
        return $stmt->fetch();
    }
    
    /**
     * Get all trips with optional filters
     * @param array $filters Optional filters (date, status_id, bus_id, driver_id, route_id, depot_id)
     * @return array List of trips
     */
    public function getAll($filters = []) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                       r.route_name, r.start_point, r.end_point,
                       b.registration_number,
                       d.driver_name,
                       ts.status_name as trip_status,
                       dep.depot_name
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['date'])) {
            $sql .= " AND s.schedule_date = :date";
            $params[':date'] = $filters['date'];
        }
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " AND s.schedule_date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $filters['start_date'];
            $params[':end_date'] = $filters['end_date'];
        }
        if (!empty($filters['status_id'])) {
            if (is_array($filters['status_id'])) {
                $placeholders = implode(',', array_fill(0, count($filters['status_id']), '?'));
                $sql .= " AND t.trip_status_id IN ($placeholders)";
                $params = array_merge($params, $filters['status_id']);
            } else {
                $sql .= " AND t.trip_status_id = :status_id";
                $params[':status_id'] = $filters['status_id'];
            }
        }
        if (!empty($filters['bus_id'])) {
            $sql .= " AND s.bus_id = :bus_id";
            $params[':bus_id'] = $filters['bus_id'];
        }
        if (!empty($filters['driver_id'])) {
            $sql .= " AND s.driver_id = :driver_id";
            $params[':driver_id'] = $filters['driver_id'];
        }
        if (!empty($filters['route_id'])) {
            $sql .= " AND s.route_id = :route_id";
            $params[':route_id'] = $filters['route_id'];
        }
        if (!empty($filters['depot_id'])) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        
        $sql .= " ORDER BY s.schedule_date DESC, s.departure_time DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get active trips (scheduled, on_time, delayed)
     * @param int|null $depotId Optional depot filter
     * @return array List of active trips
     */
    public function getActiveTrips($depotId = null) {
        $filters = ['status_id' => [1, 2, 3]]; // scheduled, on_time, delayed
        if ($depotId) {
            $filters['depot_id'] = $depotId;
        }
        return $this->getAll($filters);
    }
    
    /**
     * Get trips by driver ID
     * @param int $driverId Driver ID
     * @param int $limit Limit number of records
     * @return array List of trips
     */
    public function getTripsByDriver($driverId, $limit = 20) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                       r.route_name, r.start_point, r.end_point,
                       b.registration_number,
                       ts.status_name as trip_status
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                WHERE s.driver_id = :driver_id
                ORDER BY s.schedule_date DESC, s.departure_time DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':driver_id', $driverId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get trips by bus ID
     * @param int $busId Bus ID
     * @param int $limit Limit number of records
     * @return array List of trips
     */
    public function getTripsByBus($busId, $limit = 20) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                       r.route_name,
                       d.driver_name,
                       ts.status_name as trip_status
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                WHERE s.bus_id = :bus_id
                ORDER BY s.schedule_date DESC, s.departure_time DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':bus_id', $busId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get trip statistics
     * @param int|null $depotId Optional depot filter
     * @param string|null $startDate Optional start date
     * @param string|null $endDate Optional end date
     * @return array Statistics
     */
    public function getStatistics($depotId = null, $startDate = null, $endDate = null) {
        $sql = "SELECT 
                    COUNT(*) as total_trips,
                    SUM(CASE WHEN t.trip_status_id = 1 THEN 1 ELSE 0 END) as scheduled,
                    SUM(CASE WHEN t.trip_status_id = 2 THEN 1 ELSE 0 END) as on_time,
                    SUM(CASE WHEN t.trip_status_id = 3 THEN 1 ELSE 0 END) as delayed_trips,
                    SUM(CASE WHEN t.trip_status_id = 4 THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN t.trip_status_id = 5 THEN 1 ELSE 0 END) as cancelled,
                    ROUND(SUM(CASE WHEN t.trip_status_id = 4 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as completion_rate
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                WHERE 1=1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        if ($startDate) {
            $sql .= " AND s.schedule_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND s.schedule_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Get trip completion rate for a date range
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return float Completion rate percentage
     */
    public function getCompletionRate($startDate, $endDate, $depotId = null) {
        $stats = $this->getStatistics($depotId, $startDate, $endDate);
        return $stats['completion_rate'] ?? 0;
    }
    
    /**
     * Get delayed trips count
     * @param string|null $startDate Optional start date
     * @param string|null $endDate Optional end date
     * @param int|null $depotId Optional depot filter
     * @return int Number of delayed trips
     */
    public function getDelayedTripsCount($startDate = null, $endDate = null, $depotId = null) {
        $sql = "SELECT COUNT(*) as delayed_count
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                WHERE t.trip_status_id = 3";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        if ($startDate) {
            $sql .= " AND s.schedule_date >= :start_date";
            $params[':start_date'] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND s.schedule_date <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['delayed_count'];
    }
    
    /**
     * Get trip history for dashboard (last N trips)
     * @param int $limit Number of trips to return
     * @param int|null $depotId Optional depot filter
     * @return array List of recent trips
     */
    public function getRecentTrips($limit = 10, $depotId = null) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date,
                       r.route_name,
                       b.registration_number,
                       d.driver_name,
                       ts.status_name as trip_status,
                       dep.depot_name
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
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
     * Get trip statuses for dropdown
     * @return array List of statuses
     */
    public function getStatuses() {
        return $this->db->select('trip_status', '*', '1=1 ORDER BY trip_status_id');
    }
    
    /**
     * Get status name by ID
     * @param int $statusId Status ID
     * @return string|null Status name
     */
    public function getStatusName($statusId) {
        $status = $this->db->selectOne('trip_status', 'status_name', 'trip_status_id = :id', [':id' => $statusId]);
        return $status ? $status['status_name'] : null;
    }
    
    /**
     * Export trips to CSV
     * @param array $trips List of trips
     * @return string CSV content
     */
    public function exportToCSV($trips) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['Trip ID', 'Date', 'Departure', 'Arrival', 'Route', 'Bus', 'Driver', 'Status', 'Delay Reason', 'Depot']);
        
        foreach ($trips as $trip) {
            fputcsv($output, [
                $trip['trip_id'],
                $trip['schedule_date'],
                $trip['departure_time'],
                $trip['arrival_time'],
                $trip['route_name'],
                $trip['registration_number'],
                $trip['driver_name'],
                $trip['trip_status'],
                $trip['delay_reason'] ?? '',
                $trip['depot_name'] ?? 'N/A'
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get real-time trip updates for dashboard
     * @param int|null $depotId Optional depot filter
     * @return array List of trips with real-time status
     */
    public function getRealTimeUpdates($depotId = null) {
        $trips = $this->getActiveTrips($depotId);
        
        foreach ($trips as &$trip) {
            // Calculate delay in minutes if trip is delayed
            if ($trip['trip_status_id'] == 3) {
                $departure = strtotime($trip['departure_time']);
                $actualDeparture = $trip['actual_departure_time'] ? strtotime($trip['actual_departure_time']) : null;
                if ($actualDeparture && $actualDeparture > $departure) {
                    $trip['delay_minutes'] = round(($actualDeparture - $departure) / 60);
                } else {
                    $trip['delay_minutes'] = 0;
                }
            } else {
                $trip['delay_minutes'] = 0;
            }
            
            // Add estimated completion time
            if ($trip['trip_status_id'] == 2 || $trip['trip_status_id'] == 1) {
                $trip['estimated_completion'] = date('H:i:s', strtotime($trip['departure_time']) + (strtotime($trip['arrival_time']) - strtotime($trip['departure_time'])));
            } else {
                $trip['estimated_completion'] = null;
            }
        }
        
        return $trips;
    }
}