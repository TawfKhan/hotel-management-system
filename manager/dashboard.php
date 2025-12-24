<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$manager_id = $_SESSION['user_id'];

// Fetch manager's hotels - REMOVED 'location' column since it doesn't exist
$stmt = $pdo->prepare("SELECT id, name, status FROM hotels WHERE manager_id = ? ORDER BY id DESC");
$stmt->execute([$manager_id]);
$hotels = $stmt->fetchAll();

// Count pending bookings
$pending_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    JOIN hotels h ON r.hotel_id = h.id 
    WHERE h.manager_id = ? AND b.status = 'pending'
");
$pending_stmt->execute([$manager_id]);
$pending_count = $pending_stmt->fetchColumn();

// Count total rooms
$rooms_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM rooms r 
    JOIN hotels h ON r.hotel_id = h.id 
    WHERE h.manager_id = ?
");
$rooms_stmt->execute([$manager_id]);
$total_rooms = $rooms_stmt->fetchColumn();

// Count unread messages
$unread_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM messages 
    WHERE receiver_id = ? AND sender_id != ? AND seen = 0
");
$unread_stmt->execute([$manager_id, $manager_id]);
$unread_count = $unread_stmt->fetchColumn();

// Get revenue statistics (last 30 days) - WITH ERROR HANDLING
try {
    $revenue_stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_price), 0) as revenue
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN hotels h ON r.hotel_id = h.id
        WHERE h.manager_id = ? AND b.status = 'confirmed' 
        AND b.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $revenue_stmt->execute([$manager_id]);
    $revenue = $revenue_stmt->fetchColumn();
} catch (PDOException $e) {
    // If there's an error (like column doesn't exist), set revenue to 0
    $revenue = 0;
}

// Get occupancy rate - WITH ERROR HANDLING
try {
    $occupancy_stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT r.id) as total_rooms,
            COALESCE(COUNT(DISTINCT b.id), 0) as booked_rooms
        FROM hotels h
        LEFT JOIN rooms r ON h.id = r.hotel_id
        LEFT JOIN bookings b ON r.id = b.room_id 
            AND b.check_in <= CURDATE() 
            AND b.check_out >= CURDATE()
            AND b.status IN ('confirmed', 'checked_in')
        WHERE h.manager_id = ?
        GROUP BY h.id
    ");
    $occupancy_stmt->execute([$manager_id]);
    $occupancy_data = $occupancy_stmt->fetch();
    
    if ($occupancy_data && $occupancy_data['total_rooms'] > 0) {
        $occupancy_rate = round(($occupancy_data['booked_rooms'] * 100.0 / $occupancy_data['total_rooms']), 1);
        $total_hotel_rooms = $occupancy_data['total_rooms'];
        $booked_rooms = $occupancy_data['booked_rooms'];
    } else {
        $occupancy_rate = 0;
        $total_hotel_rooms = 0;
        $booked_rooms = 0;
    }
} catch (PDOException $e) {
    // If there's an error, set default values
    $occupancy_rate = 0;
    $total_hotel_rooms = 0;
    $booked_rooms = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard | Hotel Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #667eea;
            --primary-light: rgba(102, 126, 234, 0.1);
            --secondary: #764ba2;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1e293b;
            --dark-light: #334155;
            --light: #f8fafc;
            --gray: #94a3b8;
            --border: #475569;
            --sidebar-width: 280px;
            --card-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #0f172a;
            color: var(--light);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--dark) 0%, #0f172a 100%);
            padding: 30px 0;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--border);
            position: fixed;
            height: 100vh;
            z-index: 100;
        }

        .logo {
            padding: 0 25px 30px;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--border);
        }

        .logo h2 {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo span {
            font-size: 0.9rem;
            color: var(--gray);
            display: block;
            margin-top: 5px;
        }

        .user-info {
            display: flex;
            align-items: center;
            padding: 0 25px 30px;
            border-bottom: 1px solid var(--border);
        }

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1.2rem;
            margin-right: 15px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .user-details h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .user-details p {
            font-size: 0.85rem;
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .user-details .status-badge {
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
            display: inline-block;
        }

        .nav-menu {
            flex: 1;
            padding: 0 15px;
            overflow-y: auto;
        }

        .nav-item {
            margin-bottom: 8px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: var(--gray);
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
            font-weight: 500;
        }

        .nav-link i {
            margin-right: 12px;
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .nav-link:hover {
            background: var(--dark-light);
            color: var(--light);
        }

        .nav-link.active {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.2) 0%, rgba(118, 75, 162, 0.1) 100%);
            color: var(--primary);
            border-left: 4px solid var(--primary);
        }

        .notification-badge {
            background: var(--danger);
            color: white;
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: auto;
        }

        .logout-btn {
            margin: 20px 25px 0;
            display: flex;
            align-items: center;
            padding: 14px 20px;
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            text-decoration: none;
            border-radius: 12px;
            transition: var(--transition);
            font-weight: 500;
        }

        .logout-btn i {
            margin-right: 12px;
            font-size: 1.2rem;
        }

        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.25);
            color: #fca5a5;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background: #0f172a;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            background: var(--dark);
            padding: 25px 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 700;
        }

        .welcome-text {
            color: var(--gray);
            font-size: 1rem;
            margin-top: 8px;
        }

        .welcome-text strong {
            color: var(--primary);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .date-time {
            background: var(--dark-light);
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        /* Stats Overview */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%);
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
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

        .stat-icon.hotels {
            background: linear-gradient(135deg, var(--primary), #4f46e5);
        }

        .stat-icon.rooms {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }

        .stat-icon.bookings {
            background: linear-gradient(135deg, var(--warning), #d97706);
        }

        .stat-icon.messages {
            background: linear-gradient(135deg, var(--info), #1d4ed8);
        }

        .stat-icon.revenue {
            background: linear-gradient(135deg, var(--success), #059669);
        }

        .stat-icon.occupancy {
            background: linear-gradient(135deg, #ec4899, #db2777);
        }

        .trend-badge {
            font-size: 0.85rem;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 600;
        }

        .trend-badge.positive {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .trend-badge.negative {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 10px 0 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .stat-subtext {
            font-size: 0.85rem;
            color: var(--gray);
            margin-top: 10px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .card {
            background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%);
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }

        .card-header h2 {
            font-size: 1.4rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-header i {
            color: var(--primary);
            font-size: 1.2rem;
        }

        .card-body {
            padding: 0;
        }

        .action-list {
            list-style: none;
        }

        .action-list li {
            margin-bottom: 15px;
        }

        .action-list a {
            display: flex;
            align-items: center;
            padding: 18px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            color: var(--light);
            text-decoration: none;
            transition: var(--transition);
            font-weight: 500;
        }

        .action-list a:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(8px);
        }

        .action-list i {
            margin-right: 15px;
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .action-badge {
            background: var(--danger);
            color: white;
            font-size: 0.8rem;
            padding: 4px 12px;
            border-radius: 20px;
            margin-left: auto;
            font-weight: 600;
        }

        .action-badge.message {
            background: var(--info);
        }

        /* Hotel Calendar List */
        .hotel-list {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 10px;
        }

        .hotel-list::-webkit-scrollbar {
            width: 6px;
        }

        .hotel-list::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        .hotel-item {
            display: flex;
            align-items: center;
            padding: 18px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            margin-bottom: 12px;
            transition: var(--transition);
            text-decoration: none;
            color: var(--light);
        }

        .hotel-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(8px);
        }

        .hotel-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .hotel-details {
            flex: 1;
        }

        .hotel-name {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .hotel-location {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .hotel-status {
            font-size: 0.8rem;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 600;
        }

        .status-approved {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .sidebar {
                width: 80px;
            }
            
            .logo h2, .logo span, .user-details, .nav-link span {
                display: none;
            }
            
            .nav-link {
                justify-content: center;
                padding: 15px;
            }
            
            .nav-link i {
                margin-right: 0;
                font-size: 1.4rem;
            }
            
            .logout-btn span {
                display: none;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 20px;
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
            
            .nav-link span {
                display: inline;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
            
            .header-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .dashboard-grid {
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
                <h2>HotelMS</h2>
                <span>Manager Portal</span>
            </div>
            
            <div class="user-info">
                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['name'] ?? 'M', 0, 1)); ?>
                </div>
                <div class="user-details">
                    <h4><?php echo htmlspecialchars($_SESSION['name'] ?? 'Manager'); ?></h4>
                    <p><span class="status-badge"></span> Manager Account</p>
                </div>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-item">
                    <a href="#" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="list_hotel.php" class="nav-link">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Hotel</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_hotels.php" class="nav-link">
                        <i class="fas fa-hotel"></i>
                        <span>My Hotels</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="create_room.php" class="nav-link">
                        <i class="fas fa-bed"></i>
                        <span>Add Rooms</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="approve_booking.php" class="nav-link">
                        <i class="fas fa-calendar-check"></i>
                        <span>Bookings</span>
                        <?php if ($pending_count > 0): ?>
                            <span class="notification-badge"><?php echo $pending_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="messages.php" class="nav-link">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_stats.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i>
                        <span>Analytics</span>
                    </a>
                </div>
            </nav>
            
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div>
                    <h1>Manager Dashboard</h1>
                    <p class="welcome-text">Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'Manager'); ?></strong> 👋 Manage your hotels efficiently</p>
                </div>
                <div class="header-actions">
                    <div class="date-time">
                        <i class="far fa-clock"></i>
                        <span id="currentDateTime"></span>
                    </div>
                    <a href="list_hotel.php" class="quick-action-btn">
                        <i class="fas fa-plus"></i> Add Hotel
                    </a>
                </div>
            </div>

            <!-- Statistics Overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon hotels">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div class="trend-badge positive">Manage</div>
                    </div>
                    <div class="stat-number"><?php echo count($hotels); ?></div>
                    <div class="stat-label">Total Hotels</div>
                    <div class="stat-subtext"><?php echo count(array_filter($hotels, fn($h) => $h['status'] === 'approved')); ?> approved</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon rooms">
                            <i class="fas fa-bed"></i>
                        </div>
                        <div class="trend-badge positive">All Rooms</div>
                    </div>
                    <div class="stat-number"><?php echo $total_rooms; ?></div>
                    <div class="stat-label">Total Rooms</div>
                    <div class="stat-subtext">Across all your hotels</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon bookings">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="trend-badge positive">Action Required</div>
                    </div>
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending Bookings</div>
                    <div class="stat-subtext">Require your approval</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon messages">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="trend-badge negative">Unread</div>
                    </div>
                    <div class="stat-number"><?php echo $unread_count; ?></div>
                    <div class="stat-label">Unread Messages</div>
                    <div class="stat-subtext">From customers & admins</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon revenue">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="trend-badge positive">Last 30 days</div>
                    </div>
                    <div class="stat-number">$<?php echo number_format($revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-subtext">From confirmed bookings</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon occupancy">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="trend-badge positive">Current</div>
                    </div>
                    <div class="stat-number"><?php echo $occupancy_rate; ?>%</div>
                    <div class="stat-label">Occupancy Rate</div>
                    <div class="stat-subtext"><?php echo $booked_rooms; ?> of <?php echo $total_hotel_rooms; ?> rooms occupied</div>
                </div>
            </div>

            <!-- Dashboard Actions Grid -->
            <div class="dashboard-grid">
                <!-- Manage Hotels -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-hotel"></i> Hotel Management</h2>
                    </div>
                    <div class="card-body">
                        <ul class="action-list">
                            <li>
                                <a href="list_hotel.php">
                                    <i class="fas fa-plus-circle"></i>
                                    List a New Hotel
                                </a>
                            </li>
                            <li>
                                <a href="view_hotels.php">
                                    <i class="fas fa-edit"></i>
                                    View & Edit Hotels
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Manage Rooms -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-bed"></i> Room Management</h2>
                    </div>
                    <div class="card-body">
                        <ul class="action-list">
                            <li>
                                <a href="create_room.php">
                                    <i class="fas fa-plus"></i>
                                    Add New Rooms
                                </a>
                            </li>
                            <li>
                                <a href="view_rooms.php">
                                    <i class="fas fa-list"></i>
                                    View All Rooms
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Booking Management -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-check"></i> Booking Management</h2>
                    </div>
                    <div class="card-body">
                        <ul class="action-list">
                            <li>
                                <a href="approve_booking.php">
                                    <i class="fas fa-clock"></i>
                                    Review Pending Bookings
                                    <?php if ($pending_count > 0): ?>
                                        <span class="action-badge"><?php echo $pending_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Messages -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-envelope"></i> Messages</h2>
                    </div>
                    <div class="card-body">
                        <ul class="action-list">
                            <li>
                                <a href="messages.php">
                                    <i class="fas fa-inbox"></i>
                                    Inbox & Conversations
                                    <?php if ($unread_count > 0): ?>
                                        <span class="action-badge message"><?php echo $unread_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Calendar & Availability -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-alt"></i> Availability Calendar</h2>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom: 20px; color: var(--gray);">Select a hotel to view room availability:</p>
                        <div class="hotel-list">
                            <?php if (empty($hotels)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-hotel"></i>
                                    <p>No hotels listed yet</p>
                                    <a href="list_hotel.php" style="color: var(--primary); text-decoration: none; font-weight: 500; margin-top: 10px; display: inline-block;">List your first hotel →</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($hotels as $hotel): ?>
                                    <a href="calendar.php?hotel_id=<?php echo $hotel['id']; ?>" class="hotel-item">
                                        <div class="hotel-icon">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <div class="hotel-details">
                                            <div class="hotel-name"><?php echo htmlspecialchars($hotel['name']); ?></div>
                                            <div class="hotel-location">Hotel ID: <?php echo $hotel['id']; ?></div>
                                        </div>
                                        <div class="hotel-status status-<?php echo $hotel['status']; ?>">
                                            <?php echo ucfirst($hotel['status']); ?>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Analytics & Reports -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-bar"></i> Analytics & Reports</h2>
                    </div>
                    <div class="card-body">
                        <ul class="action-list">
                            <li>
                                <a href="view_stats.php">
                                    <i class="fas fa-chart-line"></i>
                                    Revenue & Booking Analytics
                                </a>
                            </li>
                        </ul>
                    </div>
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
        
        // Add animation to cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe all cards for animation
        document.querySelectorAll('.stat-card, .card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>