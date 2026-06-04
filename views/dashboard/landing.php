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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .navbar {
            background: rgba(0, 0, 0, 0.9) !important;
            backdrop-filter: blur(10px);
        }
        
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            padding: 100px 0;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .btn-get-started {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: bold;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
        }
        
        .btn-get-started:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            color: white;
        }
        
        .feature-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 20px;
        }
        
        .feature-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-radius: 15px;
            overflow: hidden;
            background: white;
            border: none;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 50px;
            text-align: center;
        }
        
        .about-section, .contact-section {
            background: white;
            padding: 80px 0;
        }
        
        .footer {
            background: #1a1a2e;
            color: white;
            padding: 40px 0;
        }
        
        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stats-card:hover {
            transform: scale(1.05);
        }
        
        .stats-number {
            font-size: 3rem;
            font-weight: bold;
            color: #667eea;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            .section-title {
                font-size: 1.8rem;
            }
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-bus-front"></i> SRMSS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="#stats">Statistics</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item">
                        <a href="login.php" class="btn btn-outline-light ms-2">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="hero-title">Smart Route Management & Scheduling System</h1>
                    <p class="hero-subtitle">
                        Digitalizing and streamlining route planning and scheduling processes 
                        across public transport depots in Sri Lanka.
                    </p>
                    <a href="login.php" class="btn btn-get-started">
                        <i class="bi bi-rocket-takeoff"></i> Get Started
                    </a>
                </div>
                <div class="col-lg-6 text-center floating">
                    <i class="bi bi-bus-front" style="font-size: 200px;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Key Features</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-map feature-icon"></i>
                            <h4>Route Planning</h4>
                            <p>Create, modify, and manage routes with defined start/end points, stops, and distance. Visual route mapping with Google Maps.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check feature-icon"></i>
                            <h4>Schedule Management</h4>
                            <p>Create daily, weekly, monthly timetables with conflict detection and emergency schedule adjustments.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-speedometer2 feature-icon"></i>
                            <h4>Real-Time Dashboard</h4>
                            <p>Centralized control panel with real-time trip status, resource availability, and performance analytics.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-fuel-pump feature-icon"></i>
                            <h4>Fuel & Maintenance</h4>
                            <p>Track fuel consumption, log maintenance activities, and generate eco-friendly reports.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-people feature-icon"></i>
                            <h4>Driver & Vehicle Management</h4>
                            <p>Comprehensive database for drivers, license tracking, vehicle details, and maintenance history.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <i class="bi bi-graph-up feature-icon"></i>
                            <h4>Reporting & Analytics</h4>
                            <p>Automated weekly/monthly reports with PDF/Excel export for data-driven decision making.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section id="stats" class="py-5">
        <div class="container">
            <h2 class="section-title text-white">System Statistics</h2>
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-building" style="font-size: 2rem; color: #667eea;"></i>
                        <div class="stats-number">7+</div>
                        <p>Active Depots</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-bus-front" style="font-size: 2rem; color: #667eea;"></i>
                        <div class="stats-number">50+</div>
                        <p>Registered Buses</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-people" style="font-size: 2rem; color: #667eea;"></i>
                        <div class="stats-number">40+</div>
                        <p>Active Drivers</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <i class="bi bi-map" style="font-size: 2rem; color: #667eea;"></i>
                        <div class="stats-number">15+</div>
                        <p>Active Routes</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">About SRMSS</h2>
                    <p class="lead">Smart Route Management and Scheduling System (SRMSS) is a web-based solution designed for public transport depots in Sri Lanka.</p>
                    <p>Currently, depot operations rely heavily on manual record-keeping and spreadsheets, leading to route overlaps, scheduling conflicts, delayed departures, and underutilization of vehicles.</p>
                    <p>SRMSS eliminates these issues by providing a centralized digital platform with real-time monitoring, automated conflict detection, and comprehensive reporting.</p>
                    <div class="mt-4">
                        <a href="login.php" class="btn btn-primary btn-lg">Get Started Now</a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="bi bi-diagram-3" style="font-size: 150px; color: #667eea;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact-section bg-light">
        <div class="container">
            <h2 class="section-title">Contact Us</h2>
            <div class="row">
                <div class="col-md-4 text-center mb-4">
                    <i class="bi bi-geo-alt" style="font-size: 2rem; color: #667eea;"></i>
                    <h5 class="mt-2">Address</h5>
                    <p>SRMSS Headquarters<br>Colombo, Sri Lanka</p>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <i class="bi bi-envelope" style="font-size: 2rem; color: #667eea;"></i>
                    <h5 class="mt-2">Email</h5>
                    <p>info@srmss.com<br>support@srmss.com</p>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <i class="bi bi-phone" style="font-size: 2rem; color: #667eea;"></i>
                    <h5 class="mt-2">Phone</h5>
                    <p>+94 11 232 6547<br>+94 77 123 4567</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer text-center">
        <div class="container">
            <p>&copy; <?= date('Y') ?> SRMSS - Smart Route Management & Scheduling System. All rights reserved.</p>
            <p>Developed for Advanced Software Engineering</p>
            <div class="mt-3">
                <a href="#" class="text-white me-3"><i class="bi bi-facebook"></i></a>
                <a href="#" class="text-white me-3"><i class="bi bi-twitter"></i></a>
                <a href="#" class="text-white me-3"><i class="bi bi-linkedin"></i></a>
                <a href="#" class="text-white"><i class="bi bi-github"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
        
        // Navbar background change on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(0, 0, 0, 0.95)';
            } else {
                navbar.style.background = 'rgba(0, 0, 0, 0.9)';
            }
        });
    </script>
</body>
</html>