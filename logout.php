<?php
session_start();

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
    }
});

use Classes\Auth;

$auth = new Auth();
$auth->logout();

// Redirect to login page
header("Location: login.php");
exit();
?>