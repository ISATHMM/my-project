<?php
/**
 * Google Maps Configuration Loader
 * This file loads the API key from database for use across the application
 */

// Autoload classes if not already loaded
if (!class_exists('Config\\Database')) {
    spl_autoload_register(function ($class) {
        $prefix = 'Config\\';
        $base_dir = __DIR__ . '/../config/';
        if (strpos($class, $prefix) === 0) {
            $class_name = substr($class, strlen($prefix));
            $file = $base_dir . $class_name . '.php';
            if (file_exists($file)) require $file;
            return;
        }
        
        $prefix = 'Classes\\';
        $base_dir = __DIR__ . '/../classes/';
        if (strpos($class, $prefix) === 0) {
            $class_name = substr($class, strlen($prefix));
            $file = $base_dir . $class_name . '.php';
            if (file_exists($file)) require $file;
        }
    });
}

use Config\Database;

function getGoogleMapsApiKey() {
    $db = Database::getInstance();
    $result = $db->selectOne('system_parameters', 'param_value', "param_key = 'google_maps_api_key'");
    return $result ? $result['param_value'] : '';
}

function isGoogleMapsConfigured() {
    $key = getGoogleMapsApiKey();
    return !empty($key) && $key !== '';
}

// Get the API key for use in pages
$google_maps_api_key = getGoogleMapsApiKey();
?>