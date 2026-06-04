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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
        }
        
        .navbar {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            padding: 10px 20px;
            height: 56px;
            z-index: 1000;
        }
        
        body {
            padding-top: 56px;
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
        }
        
        .sidebar .nav-link {
            color: #e9ecef;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover {
            background-color: #0f3460;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background-color: #0f3460;
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        
        .dropdown-menu {
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border: none;
        }
        
        .card-header {
            border-radius: 10px 10px 0 0 !important;
        }
        
        .btn {
            border-radius: 8px;
        }
        
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table thead th {
            background-color: #343a40;
            color: white;
            border: none;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .alert {
            border-radius: 10px;
        }
        
        .notification-dropdown {
            width: 350px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-item {
            transition: background-color 0.2s ease;
        }
        
        .notification-item:hover {
            background-color: #f8f9fa;
        }
        
        .notification-item.unread {
            background-color: #fff3cd;
        }
        
        .notification-item.unread:hover {
            background-color: #ffeaa7;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.3s ease;
        }
        
        @media (max-width: 768px) {
            body {
                padding-top: 56px;
            }
            
            .navbar {
                height: 56px;
            }
            
            .col-md-2 {
                width: 100%;
                margin-bottom: 15px;
                min-height: auto !important;
            }
            
            .col-md-10 {
                width: 100%;
            }
            
            .sidebar {
                min-height: auto;
                border-radius: 8px;
                margin-bottom: 10px;
            }
            
            .notification-dropdown {
                width: 300px;
            }
            
            .container-fluid {
                padding-left: 10px;
                padding-right: 10px;
            }
        }
        
        /* Loading spinner */
        .spinner-sm {
            width: 1rem;
            height: 1rem;
            border-width: 0.15em;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <!-- Top Navbar -->
    <nav class="navbar navbar-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php?controller=dashboard&action=index">
                <i class="bi bi-bus-front"></i> SRMSS
            </a>
            <div class="d-flex ms-auto align-items-center">
                <!-- Notification Dropdown -->
                <div class="dropdown me-3">
                    <a class="nav-link dropdown-toggle text-white" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell"></i>
                        <span id="notificationBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 10px; display: none;">0</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationDropdown">
                        <h6 class="dropdown-header">Recent Notifications</h6>
                        <div id="recentNotifications">
                            <div class="dropdown-item text-muted text-center">Loading...</div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-center" href="index.php?controller=notification&action=index">View All Notifications</a>
                    </div>
                </div>
                
                <!-- User Dropdown -->
                <div class="dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="index.php?controller=profile&action=index"><i class="bi bi-person"></i> My Profile</a></li>
                        <li><a class="dropdown-item" href="index.php?controller=settings&action=index"><i class="bi bi-gear"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <div class="row">