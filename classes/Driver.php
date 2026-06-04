<?php
namespace Classes;

use Config\Database;

class Driver {
    private $db;
    private $user;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->user = new User();
    }
    
    public function create($data) {
        // First create user account
        $userData = [
            'username' => $data['username'],
            'password' => $data['password'],
            'full_name' => $data['driver_name'],
            'email' => $data['email'],
            'contact_number' => $data['contact_number'],
            'role_id' => 4, // Driver role
            'is_active' => 1,
            'theme_preference' => 'light'
        ];
        
        $userId = $this->user->create($userData);
        
        // Then create driver record
        $driverData = [
            'driver_id' => $userId,
            'driver_name' => $data['driver_name'],
            'license_number' => $data['license_number'],
            'license_expiry_date' => $data['license_expiry_date'],
            'contact_number' => $data['contact_number'],
            'address' => $data['address'] ?? '',
            'working_hours' => 0,
            'driver_status_id' => $data['driver_status_id'] ?? 1,
            'depot_id' => $data['depot_id']
        ];
        
        return $this->db->insert('drivers', $driverData);
    }
    
    public function update($id, $data) {
        // Update driver record
        $driverData = [
            'driver_name' => $data['driver_name'],
            'license_number' => $data['license_number'],
            'license_expiry_date' => $data['license_expiry_date'],
            'contact_number' => $data['contact_number'],
            'address' => $data['address'] ?? '',
            'driver_status_id' => $data['driver_status_id'],
            'depot_id' => $data['depot_id'],
            'working_hours' => $data['working_hours'] ?? 0
        ];
        
        $result = $this->db->update('drivers', $driverData, 'driver_id = :id', [':id' => $id]);
        
        // Update user record
        $userData = [
            'full_name' => $data['driver_name'],
            'contact_number' => $data['contact_number']
        ];
        $this->user->update($id, $userData);
        
        return $result;
    }
    
    public function delete($id) {
        return $this->db->delete('drivers', 'driver_id = :id', [':id' => $id]);
    }
    
    public function softDelete($id) {
        return $this->user->delete($id);
    }
    
    public function reactivate($id) {
        return $this->db->update('users', ['is_active' => 1], 'user_id = :id', [':id' => $id]);
    }
    
    public function getById($id) {
        $sql = "SELECT d.*, ds.status_name, dep.depot_name, u.email, u.username, u.is_active
                FROM drivers d
                JOIN driver_status ds ON d.driver_status_id = ds.driver_status_id
                LEFT JOIN depots dep ON d.depot_id = dep.depot_id
                JOIN users u ON d.driver_id = u.user_id
                WHERE d.driver_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT d.*, ds.status_name, dep.depot_name, u.username, u.is_active
                FROM drivers d
                JOIN driver_status ds ON d.driver_status_id = ds.driver_status_id
                LEFT JOIN depots dep ON d.depot_id = dep.depot_id
                JOIN users u ON d.driver_id = u.user_id
                WHERE u.role_id = 4";
        $params = [];
        
        if (!empty($filters['depot_id'])) {
            $sql .= " AND d.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        if (!empty($filters['status_id'])) {
            $sql .= " AND d.driver_status_id = :status_id";
            $params[':status_id'] = $filters['status_id'];
        }
        
        $sql .= " ORDER BY d.driver_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getAvailableDrivers() {
        $availableId = $this->db->selectOne('driver_status', 'driver_status_id', "status_name = 'available'");
        return $this->getAll(['status_id' => $availableId['driver_status_id']]);
    }
    
    public function checkLicenseValidity($driverId) {
        $driver = $this->getById($driverId);
        if (!$driver) return false;
        
        $today = date('Y-m-d');
        return $driver['license_expiry_date'] >= $today;
    }
    
    public function getUpcomingSchedules($driverId) {
        $sql = "SELECT s.*, r.route_name, b.registration_number
                FROM schedules s
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses b ON s.bus_id = b.bus_id
                WHERE s.driver_id = :driver_id AND s.schedule_date >= CURDATE()
                ORDER BY s.schedule_date, s.departure_time
                LIMIT 10";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':driver_id' => $driverId]);
        return $stmt->fetchAll();
    }
    
    public function getTripHistory($driverId, $limit = 20) {
        $sql = "SELECT t.*, s.departure_time, s.arrival_time, s.schedule_date, 
                       r.route_name, ts.status_name as trip_status
                FROM trips t
                JOIN schedules s ON t.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN trip_status ts ON t.trip_status_id = ts.trip_status_id
                WHERE s.driver_id = :driver_id
                ORDER BY s.schedule_date DESC
                LIMIT :limit";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindParam(':driver_id', $driverId);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}