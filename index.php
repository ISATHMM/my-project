<?php
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Autoload classes
spl_autoload_register(function ($class) {
    $prefix = 'Config\\';
    $base_dir = __DIR__ . '/config/';
    if (strpos($class, $prefix) === 0) {
        $class_name = substr($class, strlen($prefix));
        $file = $base_dir . $class_name . '.php';
        if (file_exists($file)) require $file;
        return;
    }
    
    $prefix = 'Classes\\';
    $base_dir = __DIR__ . '/classes/';
    if (strpos($class, $prefix) === 0) {
        $class_name = substr($class, strlen($prefix));
        $file = $base_dir . $class_name . '.php';
        if (file_exists($file)) require $file;
        return;
    }
    
    $prefix = 'Controllers\\';
    $base_dir = __DIR__ . '/controllers/';
    if (strpos($class, $prefix) === 0) {
        $class_name = substr($class, strlen($prefix));
        $file = $base_dir . $class_name . '.php';
        if (file_exists($file)) require $file;
    }
});

use Classes\Auth;

$auth = new Auth();

// Simple routing - DEFAULT TO LANDING PAGE
$controller = $_GET['controller'] ?? 'dashboard';
$action = $_GET['action'] ?? 'landing';  // Changed from 'index' to 'landing'

// Map actions to methods (for dashboard special cases)
$actionMap = [
    'dashboard' => [
        'admin' => 'adminDashboard',
        'supervisor' => 'supervisorDashboard',
        'staff' => 'staffDashboard',
        'driver' => 'driverDashboard',
        'index' => 'index',
        'landing' => 'landing'  // Add this
    ]
];

// Get the actual method name
if (isset($actionMap[$controller][$action])) {
    $method = $actionMap[$controller][$action];
} else {
    $method = $action;
}

$controllerClass = 'Controllers\\' . ucfirst($controller) . 'Controller';

if (class_exists($controllerClass)) {
    $controllerObj = new $controllerClass();
    if (method_exists($controllerObj, $method)) {
        $controllerObj->$method();
    } else {
        die("Method {$method} not found in {$controllerClass}");
    }
} else {
    die("Controller {$controllerClass} not found");
}
?>