<?php
namespace Classes;

use Config\Database;

class Auth {
    private $db;
    private $user;
    private $audit;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->user = new User();
        $this->audit = new Audit();
    }
    
    public function login($username, $password) {
        $user = $this->user->authenticate($username, $password);
        
        if ($user) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role_name'];
            $_SESSION['role_id'] = $user['role_id'];
            
            // Log login action using Audit class
            $this->audit->logLogin($user['user_id']);
            
            return true;
        }
        return false;
    }
    
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            // Log logout action using Audit class
            $this->audit->logLogout($_SESSION['user_id']);
        }
        
        // Destroy all session data
        $_SESSION = array();
        
        // Delete session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) return null;
        return $this->user->getById($_SESSION['user_id']);
    }
    
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
    
    public function requireRole($role) {
        $this->requireLogin();
        if (!$this->hasRole($role)) {
            header("Location: index.php?controller=dashboard&action=index");
            exit();
        }
    }
}