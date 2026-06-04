<?php
namespace Classes;

use Config\Database;

class Depot {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        return $this->db->insert('depots', $data);
    }
    
    public function update($id, $data) {
        return $this->db->update('depots', $data, 'depot_id = :id', [':id' => $id]);
    }
    
    public function delete($id) {
        return $this->db->delete('depots', 'depot_id = :id', [':id' => $id]);
    }
    
    public function toggleStatus($id) {
        $depot = $this->getById($id);
        $newStatus = $depot['status'] === 'active' ? 'inactive' : 'active';
        return $this->update($id, ['status' => $newStatus]);
    }
    
    public function getById($id) {
        return $this->db->selectOne('depots', '*', 'depot_id = :id', [':id' => $id]);
    }
    
    public function getAll($filters = []) {
        $sql = "SELECT * FROM depots WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        $sql .= " ORDER BY depot_id";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getActiveDepots() {
        return $this->getAll(['status' => 'active']);
    }
    
    public function assignUser($depotId, $userId, $assignedBy) {
        $data = [
            'user_id' => $userId,
            'depot_id' => $depotId,
            'assigned_by' => $assignedBy,
            'assigned_at' => date('Y-m-d H:i:s')
        ];
        return $this->db->insert('user_depot_assignments', $data);
    }
    
    public function removeUserAssignment($userId, $depotId) {
        return $this->db->delete('user_depot_assignments', 'user_id = :user_id AND depot_id = :depot_id', 
            [':user_id' => $userId, ':depot_id' => $depotId]);
    }
    
    public function getDepotResources($depotId) {
        $resources = [];
        
        // Get buses
        $busSql = "SELECT bus_id, registration_number, seating_capacity, bus_status_id 
                   FROM buses WHERE depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($busSql);
        $stmt->execute([':depot_id' => $depotId]);
        $resources['buses'] = $stmt->fetchAll();
        
        // Get drivers
        $driverSql = "SELECT d.driver_id, d.driver_name, ds.status_name 
                      FROM drivers d
                      JOIN driver_status ds ON d.driver_status_id = ds.driver_status_id
                      WHERE d.depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($driverSql);
        $stmt->execute([':depot_id' => $depotId]);
        $resources['drivers'] = $stmt->fetchAll();
        
        // Get routes
        $routeSql = "SELECT route_id, route_name, is_active 
                     FROM routes WHERE depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($routeSql);
        $stmt->execute([':depot_id' => $depotId]);
        $resources['routes'] = $stmt->fetchAll();
        
        return $resources;
    }
    
    public function getStatistics($depotId) {
        $stats = [];
        
        // Bus count
        $busSql = "SELECT COUNT(*) as count FROM buses WHERE depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($busSql);
        $stmt->execute([':depot_id' => $depotId]);
        $stats['total_buses'] = $stmt->fetch()['count'];
        
        // Driver count
        $driverSql = "SELECT COUNT(*) as count FROM drivers WHERE depot_id = :depot_id";
        $stmt = $this->db->getConnection()->prepare($driverSql);
        $stmt->execute([':depot_id' => $depotId]);
        $stats['total_drivers'] = $stmt->fetch()['count'];
        
        // Route count
        $routeSql = "SELECT COUNT(*) as count FROM routes WHERE depot_id = :depot_id AND is_active = 1";
        $stmt = $this->db->getConnection()->prepare($routeSql);
        $stmt->execute([':depot_id' => $depotId]);
        $stats['active_routes'] = $stmt->fetch()['count'];
        
        return $stats;
    }
}