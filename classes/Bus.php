<?php
namespace Classes;

use Config\Database;

class Bus {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        return $this->db->insert('buses', $data);
    }
    
    public function update($id, $data) {
        return $this->db->update('buses', $data, 'bus_id = :id', [':id' => $id]);
    }
    
    public function delete($id) {
        return $this->db->delete('buses', 'bus_id = :id', [':id' => $id]);
    }
    
    public function softDelete($id) {
        $retiredId = $this->db->selectOne('bus_status', 'bus_status_id', "status_name = 'retired'");
        return $this->update($id, ['bus_status_id' => $retiredId['bus_status_id']]);
    }
    
    public function reactivate($id) {
        $availableId = $this->db->selectOne('bus_status', 'bus_status_id', "status_name = 'available'");
        return $this->update($id, ['bus_status_id' => $availableId['bus_status_id']]);
    }
    
    public function getById($id) {
        $sql = "SELECT b.*, bt.type_name, bs.status_name, ft.fuel_name, dep.depot_name
                FROM buses b
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN bus_status bs ON b.bus_status_id = bs.bus_status_id
                JOIN fuel_types ft ON b.fuel_type_id = ft.fuel_type_id
                LEFT JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE b.bus_id = :id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT b.*, bt.type_name, bs.status_name, ft.fuel_name, dep.depot_name
                FROM buses b
                JOIN bus_types bt ON b.bus_type_id = bt.bus_type_id
                JOIN bus_status bs ON b.bus_status_id = bs.bus_status_id
                JOIN fuel_types ft ON b.fuel_type_id = ft.fuel_type_id
                LEFT JOIN depots dep ON b.depot_id = dep.depot_id
                WHERE 1=1";
        $params = [];
        
        if (!empty($filters['depot_id'])) {
            $sql .= " AND b.depot_id = :depot_id";
            $params[':depot_id'] = $filters['depot_id'];
        }
        if (!empty($filters['status_id'])) {
            $sql .= " AND b.bus_status_id = :status_id";
            $params[':status_id'] = $filters['status_id'];
        }
        
        $sql .= " ORDER BY b.bus_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getAvailableBuses() {
        $availableId = $this->db->selectOne('bus_status', 'bus_status_id', "status_name = 'available'");
        return $this->getAll(['status_id' => $availableId['bus_status_id']]);
    }
    
    public function updateMileage($id, $mileage) {
        return $this->update($id, ['current_mileage' => $mileage]);
    }
    
    public function getMaintenanceHistory($busId) {
        $sql = "SELECT m.*, mt.type_name
                FROM maintenance_logs m
                JOIN maintenance_types mt ON m.maintenance_type_id = mt.maintenance_type_id
                WHERE m.bus_id = :bus_id
                ORDER BY m.maintenance_date DESC";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':bus_id' => $busId]);
        return $stmt->fetchAll();
    }
}