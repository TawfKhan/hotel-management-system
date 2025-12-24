<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];

// Statistics
$stats = [];

// Total Approved Users (customers + managers)
$stats['users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('customer', 'manager') AND status = 'approved'")->fetchColumn();

// Total Approved Managers
$stats['managers'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'manager' AND status = 'approved'")->fetchColumn();

// Total Approved Hotels
$stats['hotels'] = $pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'approved'")->fetchColumn();

// Total Rooms (across all hotels)
$stats['rooms'] = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();

// Pending counts (for quick action cards)
$pending = [];
$pending['users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$pending['hotels'] = $pdo->query("SELECT COUNT(*) FROM hotels WHERE status = 'pending'")->fetchColumn();
$pending['bookings'] = $pdo->prepare("
    SELECT COUNT(*) FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    JOIN hotels h ON r.hotel_id = h.id 
    WHERE b.status = 'pending'
")->execute() ? $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn() : 0;

// Received Messages (unread or recent)
$pending['messages'] = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ?")->execute([$admin_id]) 
    ? $pdo->query("SELECT COUNT(*) FROM messages WHERE receiver_id = $admin_id ORDER BY timestamp DESC LIMIT 10")->rowCount() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Hotel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f72585;
            --danger: #e63946;
            --dark: #1a1a2e;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --border-radius: 16px;
            --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --box-shadow-hover: 0 20px 40px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background-color: #f5f7ff;
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--dark) 0%, #16213e 100%);
            color: white;
            padding: 30px 0;
            display: flex;
            flex-direction: column;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
            z-index: 10;
        }

        .logo {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 30px;
        }

        .logo h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(to right, #4cc9f0, #4361ee);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo span {
            font-size: 0.9rem;
            color: #a1a1c2;
            display: block;
            margin-top: 5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4361ee, #4cc9f0);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .user-details h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
        }

        .user-details p {
            font-size: 0.85rem;
            color: #a1a1c2;
        }

        .nav-menu {
            flex: 1;
            padding: 0 15px;
        }

        .nav-item {
            margin-bottom: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: #b0b0d1;
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
        }

        .nav-link i {
            margin-right: 12px;
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(67, 97, 238, 0.2) 0%, rgba(76, 201, 240, 0.1) 100%);
            color: white;
            border-left: 4px solid var(--primary);
        }

        .logout-btn {
            margin: 20px 25px 0;
            display: flex;
            align-items: center;
            padding: 14px 20px;
            background: rgba(230, 57, 70, 0.2);
            color: #ff6b7a;
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
        }

        .logout-btn i {
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .logout-btn:hover {
            background: rgba(230, 57, 70, 0.3);
            color: #ff8a95;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark);
        }

        .welcome-text {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .welcome-text strong {
            color: var(--primary);
        }

        .date-time {
            background: white;
            padding: 12px 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            font-weight: 500;
            color: var(--dark);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--box-shadow-hover);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--success));
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.users {
            background: linear-gradient(135deg, #4361ee, #3f37c9);
        }

        .stat-icon.managers {
            background: linear-gradient(135deg, #4cc9f0, #4895ef);
        }

        .stat-icon.hotels {
            background: linear-gradient(135deg, #7209b7, #560bad);
        }

        .stat-icon.rooms {
            background: linear-gradient(135deg, #f72585, #b5179e);
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 1rem;
            font-weight: 500;
        }

        /* Action Cards */
        .section-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--dark);
            margin: 50px 0 25px;
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 12px;
            color: var(--primary);
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }

        .action-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-left: 5px solid;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow-hover);
        }

        .action-card.pending-users {
            border-left-color: #f72585;
        }

        .action-card.pending-hotels {
            border-left-color: #4361ee;
        }

        .action-card.pending-bookings {
            border-left-color: #4cc9f0;
        }

        .action-card.messages {
            border-left-color: #7209b7;
        }

        .action-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .action-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-right: 15px;
        }

        .pending-users .action-icon {
            background: linear-gradient(135deg, #f72585, #b5179e);
        }

        .pending-hotels .action-icon {
            background: linear-gradient(135deg, #4361ee, #3f37c9);
        }

        .pending-bookings .action-icon {
            background: linear-gradient(135deg, #4cc9f0, #4895ef);
        }

        .messages .action-icon {
            background: linear-gradient(135deg, #7209b7, #560bad);
        }

        .action-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
        }

        .action-count {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 20px 0;
            color: var(--dark);
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(90deg, var(--primary), var(--primary-light));
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            width: 100%;
            border: none;
            cursor: pointer;
        }

        .action-btn:hover {
            background: linear-gradient(90deg, var(--secondary), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }

        .action-btn i {
            margin-left: 8px;
            font-size: 0.9rem;
        }

        /* Quick Links */
        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .link-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: var(--transition);
        }

        .link-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--box-shadow-hover);
        }

        .link-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: white;
        }

        .link-card:nth-child(1) .link-icon {
            background: linear-gradient(135deg, #4361ee, #3f37c9);
        }

        .link-card:nth-child(2) .link-icon {
            background: linear-gradient(135deg, #4cc9f0, #4895ef);
        }

        .link-card:nth-child(3) .link-icon {
            background: linear-gradient(135deg, #f72585, #b5179e);
        }

        .link-card:nth-child(4) .link-icon {
            background: linear-gradient(135deg, #7209b7, #560bad);
        }

        .link-card:nth-child(5) .link-icon {
            background: linear-gradient(135deg, #f8961e, #f3722c);
        }

        .link-card:nth-child(6) .link-icon {
            background: linear-gradient(135deg, #43aa8b, #90be6d);
        }

        .link-card a {
            color: var(--dark);
            font-weight: 600;
            font-size: 1.1rem;
            text-decoration: none;
            transition: var(--transition);
        }

        .link-card:hover a {
            color: var(--primary);
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px 0;
            }

            .nav-menu {
                display: flex;
                overflow-x: auto;
                padding: 10px;
            }

            .nav-item {
                margin-bottom: 0;
                margin-right: 10px;
                flex-shrink: 0;
            }

            .user-info {
                padding: 0 20px 20px;
            }

            .logout-btn {
                margin: 20px 20px 0;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 30px;
            }

            .date-time {
                margin-top: 15px;
                align-self: stretch;
                text-align: center;
            }

            .stats-grid,
            .action-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <h2>HotelMS Admin</h2>
                <span>Management Dashboard</span>
            </div>
            
            <div class="user-info">
                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo htmlspecialchars($_SESSION['name'] ?? 'Administrator'); ?></h4>
                    <p>Administrator</p>
                </div>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-item">
                    <a href="#" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </div>
                <div class="nav-item">
                    <a href="all_users.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        All Users
                    </a>
                </div>
                <div class="nav-item">
                    <a href="all_hotels.php" class="nav-link">
                        <i class="fas fa-hotel"></i>
                        All Hotels
                    </a>
                </div>
                <div class="nav-item">
                    <a href="all_bookings.php" class="nav-link">
                        <i class="fas fa-calendar-check"></i>
                        All Bookings
                    </a>
                </div>
                <div class="nav-item">
                    <a href="admin_register_admin.php" class="nav-link">
                        <i class="fas fa-user-plus"></i>
                        Register Admin
                    </a>
                </div>
                <div class="nav-item">
                    <a href="messages.php" class="nav-link">
                        <i class="fas fa-envelope"></i>
                        Messages
                    </a>
                </div>
            </nav>
            
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div>
                    <h1>Admin Dashboard</h1>
                    <p class="welcome-text">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'Administrator'); ?></strong></p>
                </div>
                <div class="date-time">
                    <i class="far fa-clock"></i> 
                    <span id="currentDateTime"></span>
                </div>
            </div>

            <!-- Overall Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo $stats['users']; ?></div>
                            <div class="stat-label">Approved Users</div>
                        </div>
                        <div class="stat-icon users">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo $stats['managers']; ?></div>
                            <div class="stat-label">Approved Managers</div>
                        </div>
                        <div class="stat-icon managers">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo $stats['hotels']; ?></div>
                            <div class="stat-label">Approved Hotels</div>
                        </div>
                        <div class="stat-icon hotels">
                            <i class="fas fa-hotel"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo $stats['rooms']; ?></div>
                            <div class="stat-label">Total Rooms</div>
                        </div>
                        <div class="stat-icon rooms">
                            <i class="fas fa-bed"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <h2 class="section-title"><i class="fas fa-tasks"></i> Pending Actions</h2>
            <div class="action-grid">
                <div class="action-card pending-users">
                    <div class="action-header">
                        <div class="action-icon">
                            <i class="fas fa-user-clock"></i>
                        </div>
                        <div>
                            <div class="action-title">Pending Users</div>
                        </div>
                    </div>
                    <div class="action-count"><?php echo $pending['users']; ?></div>
                    <a href="pending_users.php" class="action-btn">
                        Review Pending Users <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="action-card pending-hotels">
                    <div class="action-header">
                        <div class="action-icon">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div>
                            <div class="action-title">Pending Hotels</div>
                        </div>
                    </div>
                    <div class="action-count"><?php echo $pending['hotels']; ?></div>
                    <a href="pending_hotels.php" class="action-btn">
                        Review Pending Hotels <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="action-card pending-bookings">
                    <div class="action-header">
                        <div class="action-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div>
                            <div class="action-title">Pending Bookings</div>
                        </div>
                    </div>
                    <div class="action-count"><?php echo $pending['bookings']; ?></div>
                    <a href="pending_bookings.php" class="action-btn">
                        Review Bookings <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="action-card messages">
                    <div class="action-header">
                        <div class="action-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <div class="action-title">New Messages</div>
                        </div>
                    </div>
                    <div class="action-count"><?php echo $pending['messages']; ?></div>
                    <a href="messages.php" class="action-btn">
                        View Messages <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <h2 class="section-title"><i class="fas fa-th-large"></i> System Overview</h2>
            <div class="links-grid">
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <a href="all_users.php">All Users</a>
                </div>
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <a href="all_managers.php">All Managers</a>
                </div>
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <a href="all_hotels.php">All Hotels</a>
                </div>
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <a href="all_rooms.php">All Rooms</a>
                </div>
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <a href="all_bookings.php">All Bookings</a>
                </div>
                <div class="link-card">
                    <div class="link-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <a href="admin_register_admin.php">Register New Admin</a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Update current date and time
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('currentDateTime').textContent = now.toLocaleDateString('en-US', options);
        }
        
        // Update time immediately and then every second
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // Add hover effects to cards
        document.querySelectorAll('.stat-card, .action-card, .link-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = this.classList.contains('stat-card') 
                    ? 'translateY(-8px)' 
                    : 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });
    </script>
</body>
</html>