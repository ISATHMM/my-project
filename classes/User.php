<?php
namespace Classes;

use Config\Database;

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function authenticate($username, $password) {
        $sql = "SELECT u.*, r.role_name 
                FROM users u 
                JOIN user_roles r ON u.role_id = r.role_id 
                WHERE u.username = :username AND u.is_active = 1";
        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
    
    public function create($data) {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return $this->db->insert('users', $data);
    }
    
    public function update($id, $data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return $this->db->update('users', $data, 'user_id = :id', [':id' => $id]);
    }
    
    public function delete($id) {
        return $this->db->update('users', ['is_active' => 0], 'user_id = :id', [':id' => $id]);
    }
    
    public function hardDelete($id) {
        return $this->db->delete('users', 'user_id = :id', [':id' => $id]);
    }
    
    public function getById($id) {
        return $this->db->selectOne('users', '*', 'user_id = :id', [':id' => $id]);
    }
    
    public function getAll() {
        return $this->db->select('users', '*', '1=1 ORDER BY user_id');
    }
    
    public function getByRole($roleId) {
        return $this->db->select('users', '*', 'role_id = :role_id', [':role_id' => $roleId]);
    }
    
    public function resetPassword($id, $newPassword) {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->db->update('users', ['password' => $hashed], 'user_id = :id', [':id' => $id]);
    }
}