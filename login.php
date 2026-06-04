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

$error = '';
$auth = new Auth();

// If already logged in, redirect to dashboard
if ($auth->isLoggedIn()) {
    $role = $_SESSION['role'];
    switch($role) {
        case 'admin':
            header("Location: index.php?controller=dashboard&action=admin");
            break;
        case 'supervisor':
            header("Location: index.php?controller=dashboard&action=supervisor");
            break;
        case 'staff':
            header("Location: index.php?controller=dashboard&action=staff");
            break;
        case 'driver':
            header("Location: index.php?controller=dashboard&action=driver");
            break;
        default:
            header("Location: index.php?controller=dashboard&action=index");
    }
    exit(); // ← ADD THIS (was missing)
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if ($auth->login($username, $password)) {
        // Redirect based on role
        $role = $_SESSION['role'];
        switch($role) {
            case 'admin':
                header("Location: index.php?controller=dashboard&action=admin");
                break;
            case 'supervisor':
                header("Location: index.php?controller=dashboard&action=supervisor");
                break;
            case 'staff':
                header("Location: index.php?controller=dashboard&action=staff");
                break;
            case 'driver':
                header("Location: index.php?controller=dashboard&action=driver");
                break;
            default:
                header("Location: index.php?controller=dashboard&action=index");
        }
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRMSS - Smart Route Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            max-width: 450px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            margin-top: 80px;
        }
        
        .login-header {
            background: linear-gradient(135deg, #4a00e0 0%, #8e2de2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-header h2 {
            margin: 0;
            font-size: 28px;
        }
        
        .login-header p {
            margin: 5px 0 0;
            opacity: 0.9;
        }
        
        .login-body {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 20px;
        }
        
        .login-footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            color: #666;
            font-size: 12px;
        }
        
        .system-name {
            text-align: center;
            margin-top: 20px;
            color: white;
            font-size: 14px;
            opacity: 0.8;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
        }
        
        .input-group {
            position: relative;
        }
        
        @media (max-width: 576px) {
            .login-body {
                padding: 25px;
            }
            
            .login-header {
                padding: 20px;
            }
            
            .login-card {
                margin-top: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <i class="bi bi-bus-front" style="font-size: 48px;"></i>
                    <h2>SRMSS</h2>
                    <p>Smart Route Management System</p>
                </div>
                
                <div class="login-body">
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label><i class="bi bi-person"></i> Username</label>
                            <div class="input-group">
                                <input type="text" name="username" class="form-control" placeholder="Enter your username" required autofocus>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="bi bi-lock"></i> Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                                <span class="toggle-password" onclick="togglePassword()">
                                    <i class="bi bi-eye-slash" id="toggleIcon"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="form-group mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="rememberMe">
                                <label class="form-check-label" for="rememberMe">
                                    Remember me
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-login">
                            <i class="bi bi-box-arrow-in-right"></i> Login to Dashboard
                        </button>
                    </form>
                </div>
                
                <div class="login-footer">
                    <p>&copy; <?= date('Y') ?> SRMSS - Smart Route Management System</p>
                    <p class="mb-0">Version 1.0 | All Rights Reserved</p>
                </div>
            </div>
            
            <div class="system-name">
                <i class="bi bi-shield-check"></i> Secure Login | Powered by SRMSS
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            }
        }
        
        // Enter key submit
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.querySelector('form').submit();
            }
        });
        
        // Optional: Remember me functionality (stores username)
        document.addEventListener('DOMContentLoaded', function() {
            const rememberCheckbox = document.getElementById('rememberMe');
            const usernameInput = document.querySelector('input[name="username"]');
            
            // Check if username is stored
            const savedUsername = localStorage.getItem('srmss_username');
            if (savedUsername) {
                usernameInput.value = savedUsername;
                rememberCheckbox.checked = true;
            }
            
            // Save username when checkbox is checked on submit
            document.querySelector('form').addEventListener('submit', function() {
                if (rememberCheckbox.checked) {
                    localStorage.setItem('srmss_username', usernameInput.value);
                } else {
                    localStorage.removeItem('srmss_username');
                }
            });
        });
    </script>
</body>
</html>