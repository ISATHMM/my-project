<?php
namespace Classes;

class Validation {
    
    /**
     * Validate required fields
     * @param array $data Data to validate
     * @param array $requiredFields List of required field names
     * @return array Array of missing fields (empty if all present)
     */
    public static function required($data, $requiredFields) {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                $missing[] = $field;
            }
        }
        return $missing;
    }
    
    /**
     * Validate email format
     * @param string $email Email address
     * @return bool True if valid
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate string length (min and max)
     * @param string $value String to validate
     * @param int $min Minimum length
     * @param int $max Maximum length
     * @return bool True if within range
     */
    public static function length($value, $min = 0, $max = PHP_INT_MAX) {
        $length = strlen($value);
        return $length >= $min && $length <= $max;
    }
    
    /**
     * Validate integer
     * @param mixed $value Value to validate
     * @param int|null $min Minimum value
     * @param int|null $max Maximum value
     * @return bool True if valid integer
     */
    public static function integer($value, $min = null, $max = null) {
        if (!is_numeric($value) || (int)$value != $value) {
            return false;
        }
        $intValue = (int)$value;
        if ($min !== null && $intValue < $min) return false;
        if ($max !== null && $intValue > $max) return false;
        return true;
    }
    
    /**
     * Validate decimal/float
     * @param mixed $value Value to validate
     * @param float|null $min Minimum value
     * @param float|null $max Maximum value
     * @return bool True if valid decimal
     */
    public static function decimal($value, $min = null, $max = null) {
        if (!is_numeric($value)) {
            return false;
        }
        $floatValue = (float)$value;
        if ($min !== null && $floatValue < $min) return false;
        if ($max !== null && $floatValue > $max) return false;
        return true;
    }
    
    /**
     * Validate positive number
     * @param mixed $value Value to validate
     * @return bool True if positive
     */
    public static function positive($value) {
        return is_numeric($value) && $value > 0;
    }
    
    /**
     * Validate non-negative number
     * @param mixed $value Value to validate
     * @return bool True if zero or positive
     */
    public static function nonNegative($value) {
        return is_numeric($value) && $value >= 0;
    }
    
    /**
     * Validate date format (Y-m-d)
     * @param string $date Date string
     * @return bool True if valid date
     */
    public static function date($date) {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
    
    /**
     * Validate time format (H:i:s)
     * @param string $time Time string
     * @return bool True if valid time
     */
    public static function time($time) {
        $t = \DateTime::createFromFormat('H:i:s', $time);
        return $t && $t->format('H:i:s') === $time;
    }
    
    /**
     * Validate datetime format (Y-m-d H:i:s)
     * @param string $datetime Datetime string
     * @return bool True if valid datetime
     */
    public static function datetime($datetime) {
        $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $datetime);
        return $dt && $dt->format('Y-m-d H:i:s') === $datetime;
    }
    
    /**
     * Validate that date is not in the past
     * @param string $date Date string (Y-m-d)
     * @return bool True if date is today or future
     */
    public static function dateNotPast($date) {
        if (!self::date($date)) return false;
        return $date >= date('Y-m-d');
    }
    
    /**
     * Validate that date is not in the future
     * @param string $date Date string (Y-m-d)
     * @return bool True if date is today or past
     */
    public static function dateNotFuture($date) {
        if (!self::date($date)) return false;
        return $date <= date('Y-m-d');
    }
    
    /**
     * Validate that end time is after start time
     * @param string $startTime Start time (H:i:s)
     * @param string $endTime End time (H:i:s)
     * @return bool True if end time is after start time
     */
    public static function timeOrder($startTime, $endTime) {
        if (!self::time($startTime) || !self::time($endTime)) return false;
        return strtotime($endTime) > strtotime($startTime);
    }
    
    /**
     * Validate that end date is after start date
     * @param string $startDate Start date (Y-m-d)
     * @param string $endDate End date (Y-m-d)
     * @return bool True if end date is after or equal to start date
     */
    public static function dateOrder($startDate, $endDate) {
        if (!self::date($startDate) || !self::date($endDate)) return false;
        return strtotime($endDate) >= strtotime($startDate);
    }
    
    /**
     * Validate phone number (Sri Lanka format)
     * @param string $phone Phone number
     * @return bool True if valid Sri Lanka phone number
     */
    public static function phone($phone) {
        // Sri Lanka phone numbers: 07XXXXXXXX or +947XXXXXXXX
        $pattern = '/^(?:0|94|\+94)?7[0-9]{8}$/';
        return preg_match($pattern, $phone) === 1;
    }
    
    /**
     * Validate vehicle registration number (Sri Lanka format)
     * @param string $regNumber Registration number
     * @return bool True if valid format
     */
    public static function registrationNumber($regNumber) {
        // Sri Lanka vehicle registration: NP-1234, 65-1234, etc.
        $pattern = '/^[A-Z]{2,3}-?[0-9]{3,4}$/i';
        return preg_match($pattern, $regNumber) === 1;
    }
    
    /**
     * Validate license number
     * @param string $license License number
     * @return bool True if valid format
     */
    public static function licenseNumber($license) {
        // License format: LIC12345 or similar
        $pattern = '/^[A-Z]{3}[0-9]{4,6}$/i';
        return preg_match($pattern, $license) === 1;
    }
    
    /**
     * Validate username
     * @param string $username Username
     * @return bool True if valid (alphanumeric, 3-20 chars)
     */
    public static function username($username) {
        return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username) === 1;
    }
    
    /**
     * Validate password strength
     * @param string $password Password
     * @param int $minLength Minimum length (default 6)
     * @return array Result with 'valid' (bool) and 'message' (string)
     */
    public static function password($password, $minLength = 6) {
        if (strlen($password) < $minLength) {
            return ['valid' => false, 'message' => "Password must be at least $minLength characters"];
        }
        return ['valid' => true, 'message' => 'Password is valid'];
    }
    
    /**
     * Validate that two values match
     * @param mixed $value1 First value
     * @param mixed $value2 Second value
     * @return bool True if values match
     */
    public static function matches($value1, $value2) {
        return $value1 === $value2;
    }
    
    /**
     * Validate that value is in array of allowed values
     * @param mixed $value Value to check
     * @param array $allowed Array of allowed values
     * @return bool True if value is allowed
     */
    public static function inArray($value, $allowed) {
        return in_array($value, $allowed);
    }
    
    /**
     * Validate URL
     * @param string $url URL to validate
     * @return bool True if valid URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Validate IP address
     * @param string $ip IP address
     * @return bool True if valid IP
     */
    public static function ip($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
    
    /**
     * Validate boolean
     * @param mixed $value Value to validate
     * @return bool True if boolean
     */
    public static function boolean($value) {
        return is_bool($value) || $value === 0 || $value === 1 || $value === '0' || $value === '1';
    }
    
    /**
     * Validate array of data against rules
     * @param array $data Data to validate
     * @param array $rules Validation rules
     * @return array Array of errors (empty if valid)
     */
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            
            foreach ($ruleSet as $rule => $param) {
                if (is_int($rule)) {
                    $rule = $param;
                    $param = null;
                }
                
                $valid = true;
                $errorMessage = '';
                
                switch ($rule) {
                    case 'required':
                        if ($value === null || $value === '') {
                            $valid = false;
                            $errorMessage = ucfirst($field) . ' is required';
                        }
                        break;
                    case 'email':
                        if ($value && !self::email($value)) {
                            $valid = false;
                            $errorMessage = 'Please enter a valid email address';
                        }
                        break;
                    case 'min_length':
                        if ($value && strlen($value) < $param) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . " must be at least $param characters";
                        }
                        break;
                    case 'max_length':
                        if ($value && strlen($value) > $param) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . " must not exceed $param characters";
                        }
                        break;
                    case 'integer':
                        if ($value && !self::integer($value)) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . ' must be a number';
                        }
                        break;
                    case 'positive':
                        if ($value && !self::positive($value)) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . ' must be a positive number';
                        }
                        break;
                    case 'min':
                        if ($value !== null && $value !== '' && $value < $param) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . " must be at least $param";
                        }
                        break;
                    case 'max':
                        if ($value !== null && $value !== '' && $value > $param) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . " must not exceed $param";
                        }
                        break;
                    case 'date':
                        if ($value && !self::date($value)) {
                            $valid = false;
                            $errorMessage = 'Please enter a valid date (YYYY-MM-DD)';
                        }
                        break;
                    case 'time':
                        if ($value && !self::time($value)) {
                            $valid = false;
                            $errorMessage = 'Please enter a valid time (HH:MM:SS)';
                        }
                        break;
                    case 'phone':
                        if ($value && !self::phone($value)) {
                            $valid = false;
                            $errorMessage = 'Please enter a valid phone number';
                        }
                        break;
                    case 'username':
                        if ($value && !self::username($value)) {
                            $valid = false;
                            $errorMessage = 'Username must be 3-20 characters (letters, numbers, underscore)';
                        }
                        break;
                    case 'matches':
                        if ($value !== ($data[$param] ?? null)) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . ' does not match ' . str_replace('_', ' ', $param);
                        }
                        break;
                    case 'in':
                        if ($value && !in_array($value, $param)) {
                            $valid = false;
                            $errorMessage = ucfirst($field) . ' has an invalid value';
                        }
                        break;
                }
                
                if (!$valid) {
                    $errors[$field] = $errorMessage;
                    break; // Stop checking this field after first error
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Sanitize input data
     * @param mixed $data Data to sanitize
     * @return mixed Sanitized data
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        
        // Remove HTML tags
        $data = strip_tags($data);
        // Trim whitespace
        $data = trim($data);
        // Convert special characters to HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        
        return $data;
    }
    
    /**
     * Sanitize for database input (additional safety)
     * @param string $input Input string
     * @return string Sanitized string
     */
    public static function sanitizeForDb($input) {
        return self::sanitize($input);
    }
    
    /**
     * Validate and sanitize an entire request
     * @param array $data Request data (usually $_POST)
     * @param array $rules Validation rules
     * @return array Result with 'valid' (bool), 'errors' (array), 'data' (array)
     */
    public static function validateRequest($data, $rules) {
        // First sanitize
        $sanitized = self::sanitize($data);
        
        // Then validate
        $errors = self::validate($sanitized, $rules);
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $sanitized
        ];
    }
    
    /**
     * Quick validation for bus data
     * @param array $data Bus data
     * @return array Validation result
     */
    public static function validateBus($data) {
        $rules = [
            'registration_number' => ['required', 'max_length' => 50],
            'bus_type_id' => ['required', 'integer', 'positive'],
            'seating_capacity' => ['required', 'integer', 'min' => 1, 'max' => 100],
            'fuel_type_id' => ['required', 'integer', 'positive'],
            'current_mileage' => ['integer', 'min' => 0],
            'bus_status_id' => ['required', 'integer', 'positive'],
            'depot_id' => ['required', 'integer', 'positive']
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for driver data
     * @param array $data Driver data
     * @return array Validation result
     */
    public static function validateDriver($data) {
        $rules = [
            'driver_name' => ['required', 'max_length' => 100],
            'license_number' => ['required', 'max_length' => 50],
            'license_expiry_date' => ['required', 'date'],
            'contact_number' => ['phone'],
            'driver_status_id' => ['required', 'integer', 'positive'],
            'depot_id' => ['integer', 'positive'],
            'username' => ['required', 'username'],
            'password' => ['required', 'min_length' => 6],
            'email' => ['required', 'email']
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for route data
     * @param array $data Route data
     * @return array Validation result
     */
    public static function validateRoute($data) {
        $rules = [
            'route_name' => ['required', 'max_length' => 100],
            'start_point' => ['required', 'max_length' => 100],
            'end_point' => ['required', 'max_length' => 100],
            'total_distance' => ['required', 'positive'],
            'service_type_id' => ['required', 'integer', 'positive'],
            'estimated_duration' => ['required', 'integer', 'positive'],
            'depot_id' => ['required', 'integer', 'positive'],
            'min_seat_capacity' => ['integer', 'min' => 1, 'max' => 100],
            'max_seat_capacity' => ['integer', 'min' => 1, 'max' => 100]
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for schedule data
     * @param array $data Schedule data
     * @return array Validation result
     */
    public static function validateSchedule($data) {
        $rules = [
            'route_id' => ['required', 'integer', 'positive'],
            'bus_id' => ['required', 'integer', 'positive'],
            'driver_id' => ['required', 'integer', 'positive'],
            'departure_time' => ['required', 'time'],
            'arrival_time' => ['required', 'time'],
            'schedule_date' => ['required', 'date', 'dateNotPast'],
            'schedule_type_id' => ['integer', 'positive'],
            'depot_id' => ['required', 'integer', 'positive']
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for fuel log data
     * @param array $data Fuel log data
     * @return array Validation result
     */
    public static function validateFuelLog($data) {
        $rules = [
            'bus_id' => ['required', 'integer', 'positive'],
            'fuel_date' => ['required', 'date', 'dateNotFuture'],
            'fuel_liters' => ['required', 'positive'],
            'fuel_cost' => ['required', 'positive'],
            'odometer_reading' => ['integer', 'min' => 0]
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for maintenance log data
     * @param array $data Maintenance log data
     * @return array Validation result
     */
    public static function validateMaintenanceLog($data) {
        $rules = [
            'bus_id' => ['required', 'integer', 'positive'],
            'maintenance_date' => ['required', 'date', 'dateNotFuture'],
            'maintenance_type_id' => ['required', 'integer', 'positive'],
            'cost' => ['required', 'positive'],
            'next_maintenance_due' => ['date']
        ];
        
        return self::validateRequest($data, $rules);
    }
    
    /**
     * Quick validation for depot data
     * @param array $data Depot data
     * @return array Validation result
     */
    public static function validateDepot($data) {
        $rules = [
            'depot_name' => ['required', 'max_length' => 100],
            'location' => ['required', 'max_length' => 255],
            'contact_number' => ['required', 'phone'],
            'manager_name' => ['required', 'max_length' => 100],
            'parking_capacity' => ['integer', 'min' => 0],
            'operating_hours_start' => ['time'],
            'operating_hours_end' => ['time']
        ];
        
        return self::validateRequest($data, $rules);
    }
}