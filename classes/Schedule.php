<?php
namespace Classes;

use Config\Database;

class Schedule {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new schedule
     * @param array $data Schedule data (route_id, bus_id, driver_id, departure_time, arrival_time, schedule_date, schedule_type_id, depot_id, created_by)
     * @return int|false Last insert ID or false on failure
     */
    public function create($data) {
        // Set default values
        $data['schedule_status_id'] = $data['schedule_status_id'] ?? 1; // 1 = scheduled
        $data['created_at'] = date('Y-m-d H:i:s');
        
        // Validate time (arrival must be after departure)
        if ($data['arrival_time'] <= $data['departure_time']) {
            throw new \Exception("Arrival time must be after departure time");
        }
        
        // Check for conflicts before inserting
        $conflicts = $this->checkConflicts(
            $data['bus_id'], 
            $data['driver_id'], 
            $data['departure_time'], 
            $data['arrival_time'], 
            $data['schedule_date']
        );
        
        if ($conflicts['bus_conflict']) {
            throw new \Exception("Bus is already assigned to another schedule at this time");
        }
        
        if ($conflicts['driver_conflict']) {
            throw new \Exception("Driver is already assigned to another schedule at this time");
        }
        
        // Insert schedule
        $scheduleId = $this->db->insert('schedules', $data);
        
        // Automatically create a trip for this schedule
        if ($scheduleId) {
            $tripObj = new Trip();
            $tripObj->createFromSchedule($scheduleId);
        }
        
        return $scheduleId;
    }
    
    /**
     * Update an existing schedule
     * @param int $id Schedule ID
     * @param array $data Schedule data to update
     * @return int Number of affected rows
     */
    public function update($id, $data) {
        // Validate time if both times are being updated
        if (isset($data['departure_time']) && isset($data['arrival_time']) && 
            $data['arrival_time'] <= $data['departure_time']) {
            throw new \Exception("Arrival time must be after departure time");
        }
        
        // Get current schedule for conflict checking
        $current = $this->getById($id);
        
        // Check for conflicts (excluding current schedule)
        $busId = $data['bus_id'] ?? $current['bus_id'];
        $driverId = $data['driver_id'] ?? $current['driver_id'];
        $departureTime = $data['departure_time'] ?? $current['departure_time'];
        $arrivalTime = $data['arrival_time'] ?? $current['arrival_time'];
        $scheduleDate = $data['schedule_date'] ?? $current['schedule_date'];
        
        $conflicts = $this->checkConflicts($busId, $driverId, $departureTime, $arrivalTime, $scheduleDate, $id);
        
        if ($conflicts['bus_conflict']) {
            throw new \Exception("Bus is already assigned to another schedule at this time");
        }
        
        if ($conflicts['driver_conflict']) {
            throw new \Exception("Driver is already assigned to another schedule at this time");
        }
        
        return $this->db->update('schedules', $data, 'schedule_id = :id', [':id' => $id]);
    }
    
    /**
     * Delete a schedule (soft delete - set status to cancelled)
     * @param int $id Schedule ID
     * @return int Number of affected rows
     */
    public function delete($id) {
        // Get cancelled status ID
        $cancelledId = $this->db->selectOne('schedule_status', 'schedule_status_id', "status_name = 'cancelled'");
        $statusId = $cancelledId ? $cancelledId['schedule_status_id'] : 3;
        
        return $this->db->update('schedules', ['schedule_status_id' => $statusId], 'schedule_id = :id', [':id' => $id]);
    }
    
    /**
     * Hard delete a schedule (permanently remove)
     * @param int $id Schedule ID
     * @return int Number of affected rows
     */
    public function hardDelete($id) {
        // First delete associated trips
        $this->db->delete('trips', 'schedule_id = :id', [':id' => $id]);
        // Then delete schedule
        return $this->db->delete('schedules', 'schedule_id = :id', [':id' => $id]);
    }
    
    /**
     * Get schedule by ID with all related details
     * @param int $id Schedule ID
     * @return array|null Schedule data or null if not found
     */
    public function getById($id) {
        $sql = "SELECT s.*, r.route_name, r.start_point, r.end_point, r.total_distance,
                       b.registration_number, b.seating_capacity,
                       d.driver_name, d.license_number,
                       st.type_name as schedule_type, ss.status_name as schedule_status,
                       dep.depot_name, u.full_name as created_by_name
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN schedule_types st ON s.schedule_type_id = st.schedule_type_id
                JOIN schedule_status ss ON s.schedule_status_id = ss.schedule_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
                LEFT JOIN users u ON s.created_by = u.user_id
                WHERE s.schedule_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all schedules with optional filters
     * @param array $filters Optional filters (date, depot_id, status_id, bus_id, driver_id, route_id)
     * @return array List of schedules
     */
    public function getAll($filters = []) {
        $sql = "SELECT s.*, r.route_name, b.registration_number, d.driver_name, 
                       st.type_name as schedule_type, ss.status_name as schedule_status,
                       dep.depot_name
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN schedule_types st ON s.schedule_type_id = st.schedule_type_id
                JOIN schedule_status ss ON s.schedule_status_id = ss.schedule_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['date'])) {
            $sql .= " AND DATE(s.schedule_date) = :date";
            $params[':date'] = $filters['date'];
        }
        if (!empty($filters['depot_id'])) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        if (!empty($filters['status_id'])) {
            $sql .= " AND s.schedule_status_id = :status_id";
            $params[':status_id'] = $filters['status_id'];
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
        
        $sql .= " ORDER BY s.schedule_date DESC, s.departure_time ASC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get schedules by date
     * @param string $date Date in Y-m-d format
     * @param int|null $depotId Optional depot filter
     * @return array List of schedules
     */
    public function getSchedulesByDate($date, $depotId = null) {
        $filters = ['date' => $date];
        if ($depotId) {
            $filters['depot_id'] = $depotId;
        }
        return $this->getAll($filters);
    }
    
    /**
     * Get schedules by date range
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param int|null $depotId Optional depot filter
     * @return array List of schedules
     */
    public function getSchedulesByDateRange($startDate, $endDate, $depotId = null) {
        $sql = "SELECT s.*, r.route_name, b.registration_number, d.driver_name, 
                       st.type_name as schedule_type, ss.status_name as schedule_status,
                       dep.depot_name
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN schedule_types st ON s.schedule_type_id = st.schedule_type_id
                JOIN schedule_status ss ON s.schedule_status_id = ss.schedule_status_id
                LEFT JOIN depots dep ON s.depot_id = dep.depot_id
                WHERE s.schedule_date BETWEEN :start_date AND :end_date";
        $params = [':start_date' => $startDate, ':end_date' => $endDate];
        
        if ($depotId) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " ORDER BY s.schedule_date, s.departure_time";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get schedules for calendar view (grouped by date)
     * @param int $month Month number (1-12)
     * @param int $year Year
     * @param int|null $depotId Optional depot filter
     * @return array Schedules grouped by date
     */
    public function getCalendarEvents($month, $year, $depotId = null) {
        $startDate = "$year-$month-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        
        $schedules = $this->getSchedulesByDateRange($startDate, $endDate, $depotId);
        
        $events = [];
        foreach ($schedules as $schedule) {
            $date = $schedule['schedule_date'];
            if (!isset($events[$date])) {
                $events[$date] = [];
            }
            $events[$date][] = [
                'schedule_id' => $schedule['schedule_id'],
                'time' => substr($schedule['departure_time'], 0, 5),
                'route_name' => $schedule['route_name'],
                'bus' => $schedule['registration_number'],
                'driver' => $schedule['driver_name'],
                'status' => $schedule['schedule_status']
            ];
        }
        
        return $events;
    }
    
    /**
     * Check for conflicts (bus or driver already assigned at same time)
     * @param int $busId Bus ID
     * @param int $driverId Driver ID
     * @param string $departureTime Departure time
     * @param string $arrivalTime Arrival time
     * @param string $scheduleDate Schedule date
     * @param int|null $scheduleId Schedule ID to exclude (for updates)
     * @return array Conflict status
     */
    public function checkConflicts($busId, $driverId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId = null) {
        $busConflict = $this->checkBusConflict($busId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId);
        $driverConflict = $this->checkDriverConflict($driverId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId);
        
        return [
            'bus_conflict' => $busConflict,
            'driver_conflict' => $driverConflict
        ];
    }
    
    /**
     * Check if bus is already assigned at the given time
     */
    private function checkBusConflict($busId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId = null) {
        $sql = "SELECT COUNT(*) as count FROM schedules 
                WHERE bus_id = :bus_id AND schedule_date = :schedule_date 
                AND ((departure_time <= :arrival_time AND arrival_time >= :departure_time) 
                     OR (departure_time <= :departure_time AND arrival_time >= :departure_time)
                     OR (departure_time >= :departure_time AND arrival_time <= :arrival_time))";
        $params = [
            ':bus_id' => $busId,
            ':schedule_date' => $scheduleDate,
            ':departure_time' => $departureTime,
            ':arrival_time' => $arrivalTime
        ];
        
        if ($scheduleId) {
            $sql .= " AND schedule_id != :schedule_id";
            $params[':schedule_id'] = $scheduleId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Check if driver is already assigned at the given time
     */
    private function checkDriverConflict($driverId, $departureTime, $arrivalTime, $scheduleDate, $scheduleId = null) {
        $sql = "SELECT COUNT(*) as count FROM schedules 
                WHERE driver_id = :driver_id AND schedule_date = :schedule_date 
                AND ((departure_time <= :arrival_time AND arrival_time >= :departure_time) 
                     OR (departure_time <= :departure_time AND arrival_time >= :departure_time)
                     OR (departure_time >= :departure_time AND arrival_time <= :arrival_time))";
        $params = [
            ':driver_id' => $driverId,
            ':schedule_date' => $scheduleDate,
            ':departure_time' => $departureTime,
            ':arrival_time' => $arrivalTime
        ];
        
        if ($scheduleId) {
            $sql .= " AND schedule_id != :schedule_id";
            $params[':schedule_id'] = $scheduleId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch()['count'] > 0;
    }
    
    /**
     * Check if a bus is available at the given time
     * @param int $busId Bus ID
     * @param string $date Date
     * @param string $timeFrom Start time
     * @param string $timeTo End time
     * @return bool True if available
     */
    public function isBusAvailable($busId, $date, $timeFrom, $timeTo) {
        return !$this->checkBusConflict($busId, $timeFrom, $timeTo, $date);
    }
    
    /**
     * Check if a driver is available at the given time
     * @param int $driverId Driver ID
     * @param string $date Date
     * @param string $timeFrom Start time
     * @param string $timeTo End time
     * @return bool True if available
     */
    public function isDriverAvailable($driverId, $date, $timeFrom, $timeTo) {
        return !$this->checkDriverConflict($driverId, $timeFrom, $timeTo, $date);
    }
    
    /**
     * Get available buses for a given time slot
     * @param string $date Date
     * @param string $timeFrom Start time
     * @param string $timeTo End time
     * @param int|null $depotId Optional depot filter
     * @return array List of available buses
     */
    public function getAvailableBuses($date, $timeFrom, $timeTo, $depotId = null) {
        $busObj = new Bus();
        $allBuses = $busObj->getAvailableBuses();
        
        $availableBuses = [];
        foreach ($allBuses as $bus) {
            if ($depotId && $bus['depot_id'] != $depotId) {
                continue;
            }
            if ($this->isBusAvailable($bus['bus_id'], $date, $timeFrom, $timeTo)) {
                $availableBuses[] = $bus;
            }
        }
        
        return $availableBuses;
    }
    
    /**
     * Get available drivers for a given time slot
     * @param string $date Date
     * @param string $timeFrom Start time
     * @param string $timeTo End time
     * @param int|null $depotId Optional depot filter
     * @return array List of available drivers
     */
    public function getAvailableDrivers($date, $timeFrom, $timeTo, $depotId = null) {
        $driverObj = new Driver();
        $allDrivers = $driverObj->getAvailableDrivers();
        
        $availableDrivers = [];
        foreach ($allDrivers as $driver) {
            if ($depotId && $driver['depot_id'] != $depotId) {
                continue;
            }
            if ($this->isDriverAvailable($driver['driver_id'], $date, $timeFrom, $timeTo)) {
                $availableDrivers[] = $driver;
            }
        }
        
        return $availableDrivers;
    }
    
    /**
     * Get schedule statistics
     * @param int|null $depotId Optional depot filter
     * @return array Statistics
     */
    public function getStatistics($depotId = null) {
        $sql = "SELECT 
                    COUNT(*) as total_schedules,
                    SUM(CASE WHEN schedule_status_id = 1 THEN 1 ELSE 0 END) as scheduled,
                    SUM(CASE WHEN schedule_status_id = 4 THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN schedule_status_id = 3 THEN 1 ELSE 0 END) as cancelled
                FROM schedules WHERE 1=1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Get upcoming schedules (today and future)
     * @param int|null $depotId Optional depot filter
     * @param int $limit Limit number of records
     * @return array List of upcoming schedules
     */
    public function getUpcomingSchedules($depotId = null, $limit = 10) {
        $sql = "SELECT s.*, r.route_name, b.registration_number, d.driver_name,
                       ss.status_name as schedule_status
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                JOIN drivers d ON s.driver_id = d.driver_id
                JOIN schedule_status ss ON s.schedule_status_id = ss.schedule_status_id
                WHERE s.schedule_date >= CURDATE()
                AND s.schedule_status_id = 1";
        $params = [];
        
        if ($depotId) {
            $sql .= " AND s.depot_id = :depot_id";
            $params[':depot_id'] = $depotId;
        }
        
        $sql .= " ORDER BY s.schedule_date, s.departure_time LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Export schedules to CSV
     * @param array $schedules List of schedules
     * @return string CSV content
     */
    public function exportToCSV($schedules) {
        $output = fopen('php://temp', 'w');
        fputcsv($output, ['ID', 'Date', 'Departure', 'Arrival', 'Route', 'Bus', 'Driver', 'Type', 'Status', 'Depot']);
        
        foreach ($schedules as $schedule) {
            fputcsv($output, [
                $schedule['schedule_id'],
                $schedule['schedule_date'],
                $schedule['departure_time'],
                $schedule['arrival_time'],
                $schedule['route_name'],
                $schedule['registration_number'],
                $schedule['driver_name'],
                $schedule['schedule_type'] ?? 'Daily',
                $schedule['schedule_status'] ?? 'Scheduled',
                $schedule['depot_name'] ?? 'N/A'
            ]);
        }
        
        rewind($output);
        return stream_get_contents($output);
    }
    
    /**
     * Get schedule statuses for dropdown
     * @return array List of statuses
     */
    public function getStatuses() {
        return $this->db->select('schedule_status', '*', '1=1');
    }
    
    /**
     * Get schedule types for dropdown
     * @return array List of types
     */
    public function getTypes() {
        return $this->db->select('schedule_types', '*', '1=1');
    }
}