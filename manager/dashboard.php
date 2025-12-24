<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$manager_id = $_SESSION['user_id'];

// Get the requested page from URL
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Function to check if file exists and is accessible
function isValidPage($page) {
    $allowed_pages = [
        'dashboard', 'list_hotel', 'view_hotels', 'create_room', 
        'view_rooms', 'approve_booking', 'messages', 'view_stats',
        'calendar'
    ];
    
    // Check if it's a valid page
    if (!in_array($page, $allowed_pages)) {
        return false;
    }
    
    // Check if the file exists
    $page_file = $page . '.php';
    return file_exists($page_file);
}

// Load the appropriate page content
if ($page === 'dashboard') {
    // Dashboard statistics (keep your existing dashboard logic here)
    $stmt = $pdo->prepare("SELECT id, name, status FROM hotels WHERE manager_id = ? ORDER BY id DESC");
    $stmt->execute([$manager_id]);
    $hotels = $stmt->fetchAll();

    $pending_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM bookings b 
        JOIN rooms r ON b.room_id = r.id 
        JOIN hotels h ON r.hotel_id = h.id 
        WHERE h.manager_id = ? AND b.status = 'pending'
    ");
    $pending_stmt->execute([$manager_id]);
    $pending_count = $pending_stmt->fetchColumn();

    $rooms_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM rooms r 
        JOIN hotels h ON r.hotel_id = h.id 
        WHERE h.manager_id = ?
    ");
    $rooms_stmt->execute([$manager_id]);
    $total_rooms = $rooms_stmt->fetchColumn();

    $unread_stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM messages 
        WHERE receiver_id = ? AND sender_id != ? AND seen = 0
    ");
    $unread_stmt->execute([$manager_id, $manager_id]);
    $unread_count = $unread_stmt->fetchColumn();
    
    // Load dashboard content
    $page_content = 'dashboard_content.php';
} else {
    // For other pages, load their content
    if (isValidPage($page)) {
        $page_content = $page . '.php';
    } else {
        // If page doesn't exist, show 404
        $page_content = '404.php';
        $page = 'dashboard';
    }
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

        /* Sidebar - Fixed */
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
            left: 0;
            top: 0;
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
            cursor: pointer;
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

        /* Main Content Area */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
            background: #0f172a;
            min-height: 100vh;
        }

        /* Header - Fixed */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            background: var(--dark);
            padding: 25px 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 0;
            z-index: 50;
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
            cursor: pointer;
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        /* Content Container */
        .content-container {
            background: var(--dark);
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            min-height: 60vh;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 50px;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
            
            .header h1 {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: fixed;
                bottom: 0;
                top: auto;
                padding: 10px;
                height: 70px;
            }
            
            .logo, .user-info, .logout-btn {
                display: none;
            }
            
            .nav-menu {
                display: flex;
                justify-content: space-around;
                padding: 0;
            }
            
            .nav-item {
                margin: 0;
                flex: 1;
            }
            
            .nav-link {
                flex-direction: column;
                padding: 10px;
                font-size: 0.8rem;
            }
            
            .nav-link i {
                margin-right: 0;
                margin-bottom: 5px;
                font-size: 1.2rem;
            }
            
            .nav-link span {
                display: block;
                font-size: 0.7rem;
            }
            
            .main-content {
                margin-left: 0;
                margin-bottom: 70px;
                padding: 20px;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
                margin-bottom: 20px;
                padding: 20px;
            }
            
            .header-actions {
                width: 100%;
                flex-direction: column;
                gap: 10px;
            }
            
            .date-time, .quick-action-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Fixed Sidebar -->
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
                    <a href="?page=dashboard" class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>" data-page="dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=list_hotel" class="nav-link <?php echo $page === 'list_hotel' ? 'active' : ''; ?>" data-page="list_hotel">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add Hotel</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=view_hotels" class="nav-link <?php echo $page === 'view_hotels' ? 'active' : ''; ?>" data-page="view_hotels">
                        <i class="fas fa-hotel"></i>
                        <span>My Hotels</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=create_room" class="nav-link <?php echo $page === 'create_room' ? 'active' : ''; ?>" data-page="create_room">
                        <i class="fas fa-bed"></i>
                        <span>Add Rooms</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=approve_booking" class="nav-link <?php echo $page === 'approve_booking' ? 'active' : ''; ?>" data-page="approve_booking">
                        <i class="fas fa-calendar-check"></i>
                        <span>Bookings</span>
                        <?php if (isset($pending_count) && $pending_count > 0): ?>
                            <span class="notification-badge"><?php echo $pending_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=messages" class="nav-link <?php echo $page === 'messages' ? 'active' : ''; ?>" data-page="messages">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                        <?php if (isset($unread_count) && $unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="?page=view_stats" class="nav-link <?php echo $page === 'view_stats' ? 'active' : ''; ?>" data-page="view_stats">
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

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Fixed Header -->
            <div class="header">
                <div>
                    <h1 id="page-title">
                        <?php 
                        $page_titles = [
                            'dashboard' => 'Manager Dashboard',
                            'list_hotel' => 'Add New Hotel',
                            'view_hotels' => 'My Hotels',
                            'create_room' => 'Add Rooms',
                            'view_rooms' => 'Room Management',
                            'approve_booking' => 'Booking Approvals',
                            'messages' => 'Messages',
                            'view_stats' => 'Analytics & Reports',
                            'calendar' => 'Availability Calendar'
                        ];
                        echo $page_titles[$page] ?? 'Manager Dashboard';
                        ?>
                    </h1>
                    <p class="welcome-text" id="welcome-text">
                        <?php if ($page === 'dashboard'): ?>
                            Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name'] ?? 'Manager'); ?></strong> 👋 Manage your hotels efficiently
                        <?php else: ?>
                            <?php echo $page_titles[$page] ?? 'Manager Dashboard'; ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="header-actions">
                    <div class="date-time">
                        <i class="far fa-clock"></i>
                        <span id="currentDateTime"></span>
                    </div>
                    <?php if ($page === 'dashboard'): ?>
                        <a href="?page=list_hotel" class="quick-action-btn">
                            <i class="fas fa-plus"></i> Add Hotel
                        </a>
                    <?php elseif ($page === 'view_hotels'): ?>
                        <a href="?page=list_hotel" class="quick-action-btn">
                            <i class="fas fa-plus"></i> Add New Hotel
                        </a>
                    <?php elseif ($page === 'view_rooms'): ?>
                        <a href="?page=create_room" class="quick-action-btn">
                            <i class="fas fa-plus"></i> Add Rooms
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner"></div>
                <p>Loading content...</p>
            </div>

            <!-- Dynamic Content Container -->
            <div class="content-container" id="contentContainer">
                <?php 
                // Include the appropriate content based on page
                if ($page === 'dashboard') {
                    // Include dashboard content directly
                    ?>
                    <!-- Dashboard Statistics -->
                    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 40px;">
                        <div class="stat-card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 25px; box-shadow: var(--card-shadow); transition: var(--transition); border: 1px solid var(--border); position: relative; overflow: hidden;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <div class="stat-icon" style="width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; background: linear-gradient(135deg, var(--primary), #4f46e5);">
                                    <i class="fas fa-hotel"></i>
                                </div>
                                <div class="trend-badge positive" style="background: rgba(16, 185, 129, 0.2); color: var(--success); font-size: 0.85rem; padding: 4px 12px; border-radius: 20px; font-weight: 600;">Manage</div>
                            </div>
                            <div class="stat-number" style="font-size: 2.5rem; font-weight: 700; margin: 10px 0 5px;"><?php echo count($hotels); ?></div>
                            <div class="stat-label" style="color: var(--gray); font-size: 0.95rem; font-weight: 500;">Total Hotels</div>
                            <div class="stat-subtext" style="font-size: 0.85rem; color: var(--gray); margin-top: 10px;"><?php echo count(array_filter($hotels, fn($h) => $h['status'] === 'approved')); ?> approved</div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 25px; box-shadow: var(--card-shadow); transition: var(--transition); border: 1px solid var(--border); position: relative; overflow: hidden;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <div class="stat-icon" style="width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                                    <i class="fas fa-bed"></i>
                                </div>
                                <div class="trend-badge positive" style="background: rgba(16, 185, 129, 0.2); color: var(--success); font-size: 0.85rem; padding: 4px 12px; border-radius: 20px; font-weight: 600;">All Rooms</div>
                            </div>
                            <div class="stat-number" style="font-size: 2.5rem; font-weight: 700; margin: 10px 0 5px;"><?php echo $total_rooms; ?></div>
                            <div class="stat-label" style="color: var(--gray); font-size: 0.95rem; font-weight: 500;">Total Rooms</div>
                            <div class="stat-subtext" style="font-size: 0.85rem; color: var(--gray); margin-top: 10px;">Across all your hotels</div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 25px; box-shadow: var(--card-shadow); transition: var(--transition); border: 1px solid var(--border); position: relative; overflow: hidden;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <div class="stat-icon" style="width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; background: linear-gradient(135deg, var(--warning), #d97706);">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="trend-badge positive" style="background: rgba(16, 185, 129, 0.2); color: var(--success); font-size: 0.85rem; padding: 4px 12px; border-radius: 20px; font-weight: 600;">Action Required</div>
                            </div>
                            <div class="stat-number" style="font-size: 2.5rem; font-weight: 700; margin: 10px 0 5px;"><?php echo $pending_count; ?></div>
                            <div class="stat-label" style="color: var(--gray); font-size: 0.95rem; font-weight: 500;">Pending Bookings</div>
                            <div class="stat-subtext" style="font-size: 0.85rem; color: var(--gray); margin-top: 10px;">Require your approval</div>
                        </div>
                        
                        <div class="stat-card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 25px; box-shadow: var(--card-shadow); transition: var(--transition); border: 1px solid var(--border); position: relative; overflow: hidden;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                                <div class="stat-icon" style="width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; background: linear-gradient(135deg, var(--info), #1d4ed8);">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="trend-badge negative" style="background: rgba(239, 68, 68, 0.2); color: var(--danger); font-size: 0.85rem; padding: 4px 12px; border-radius: 20px; font-weight: 600;">Unread</div>
                            </div>
                            <div class="stat-number" style="font-size: 2.5rem; font-weight: 700; margin: 10px 0 5px;"><?php echo $unread_count; ?></div>
                            <div class="stat-label" style="color: var(--gray); font-size: 0.95rem; font-weight: 500;">Unread Messages</div>
                            <div class="stat-subtext" style="font-size: 0.85rem; color: var(--gray); margin-top: 10px;">From customers & admins</div>
                        </div>
                    </div>

                    <!-- Dashboard Actions Grid -->
                    <div class="dashboard-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 25px; margin-bottom: 40px;">
                        <!-- Manage Hotels -->
                        <div class="card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--card-shadow); border: 1px solid var(--border); transition: var(--transition);">
                            <div class="card-header" style="display: flex; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                                <h2 style="font-size: 1.4rem; font-weight: 600; display: flex; align-items: center; gap: 12px;">
                                    <i class="fas fa-hotel" style="color: var(--primary); font-size: 1.2rem;"></i>
                                    Hotel Management
                                </h2>
                            </div>
                            <div class="card-body" style="padding: 0;">
                                <ul class="action-list" style="list-style: none;">
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=list_hotel" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-plus-circle" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            List a New Hotel
                                        </a>
                                    </li>
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=view_hotels" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-edit" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            View & Edit Hotels
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Manage Rooms -->
                        <div class="card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--card-shadow); border: 1px solid var(--border); transition: var(--transition);">
                            <div class="card-header" style="display: flex; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                                <h2 style="font-size: 1.4rem; font-weight: 600; display: flex; align-items: center; gap: 12px;">
                                    <i class="fas fa-bed" style="color: var(--primary); font-size: 1.2rem;"></i>
                                    Room Management
                                </h2>
                            </div>
                            <div class="card-body" style="padding: 0;">
                                <ul class="action-list" style="list-style: none;">
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=create_room" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-plus" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            Add New Rooms
                                        </a>
                                    </li>
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=view_rooms" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-list" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            View All Rooms
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Booking Management -->
                        <div class="card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--card-shadow); border: 1px solid var(--border); transition: var(--transition);">
                            <div class="card-header" style="display: flex; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                                <h2 style="font-size: 1.4rem; font-weight: 600; display: flex; align-items: center; gap: 12px;">
                                    <i class="fas fa-calendar-check" style="color: var(--primary); font-size: 1.2rem;"></i>
                                    Booking Management
                                </h2>
                            </div>
                            <div class="card-body" style="padding: 0;">
                                <ul class="action-list" style="list-style: none;">
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=approve_booking" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-clock" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            Review Pending Bookings
                                            <?php if ($pending_count > 0): ?>
                                                <span class="action-badge" style="background: var(--danger); color: white; font-size: 0.8rem; padding: 4px 12px; border-radius: 20px; margin-left: auto; font-weight: 600;"><?php echo $pending_count; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Messages -->
                        <div class="card" style="background: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%); border-radius: var(--border-radius); padding: 30px; box-shadow: var(--card-shadow); border: 1px solid var(--border); transition: var(--transition);">
                            <div class="card-header" style="display: flex; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                                <h2 style="font-size: 1.4rem; font-weight: 600; display: flex; align-items: center; gap: 12px;">
                                    <i class="fas fa-envelope" style="color: var(--primary); font-size: 1.2rem;"></i>
                                    Messages
                                </h2>
                            </div>
                            <div class="card-body" style="padding: 0;">
                                <ul class="action-list" style="list-style: none;">
                                    <li style="margin-bottom: 15px;">
                                        <a href="?page=messages" style="display: flex; align-items: center; padding: 18px 20px; background: rgba(255, 255, 255, 0.05); border-radius: 12px; color: var(--light); text-decoration: none; transition: var(--transition); font-weight: 500;">
                                            <i class="fas fa-inbox" style="margin-right: 15px; font-size: 1.2rem; width: 24px; text-align: center;"></i>
                                            Inbox & Conversations
                                            <?php if ($unread_count > 0): ?>
                                                <span class="action-badge message" style="background: var(--info); color: white; font-size: 0.8rem; padding: 4px 12px; border-radius: 20px; margin-left: auto; font-weight: 600;"><?php echo $unread_count; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <?php
                } elseif (file_exists($page_content)) {
                    // Include other pages
                    include($page_content);
                } else {
                    echo '<div class="empty-state" style="text-align: center; padding: 40px 20px; color: var(--gray);">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                            <h3>Page Not Found</h3>
                            <p>The requested page could not be loaded.</p>
                            <a href="?page=dashboard" style="color: var(--primary); text-decoration: none; font-weight: 500; margin-top: 10px; display: inline-block;">Return to Dashboard →</a>
                          </div>';
                }
                ?>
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

        // Handle navigation clicks without full page reload
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link[data-page]');
            const quickActionBtns = document.querySelectorAll('.quick-action-btn');
            const contentContainer = document.getElementById('contentContainer');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const pageTitle = document.getElementById('page-title');
            const welcomeText = document.getElementById('welcome-text');
            
            // Page titles mapping
            const pageTitles = {
                'dashboard': 'Manager Dashboard',
                'list_hotel': 'Add New Hotel',
                'view_hotels': 'My Hotels',
                'create_room': 'Add Rooms',
                'view_rooms': 'Room Management',
                'approve_booking': 'Booking Approvals',
                'messages': 'Messages',
                'view_stats': 'Analytics & Reports',
                'calendar': 'Availability Calendar'
            };
            
            // Welcome text mapping
            const welcomeTexts = {
                'dashboard': 'Welcome back, <strong><?php echo htmlspecialchars($_SESSION['name'] ?? "Manager"); ?></strong> 👋 Manage your hotels efficiently',
                'list_hotel': 'Add a new hotel to your portfolio',
                'view_hotels': 'Manage your hotel properties',
                'create_room': 'Add rooms to your hotels',
                'view_rooms': 'Manage room inventory and pricing',
                'approve_booking': 'Review and approve booking requests',
                'messages': 'Communicate with customers and admins',
                'view_stats': 'View performance analytics and reports',
                'calendar': 'Manage room availability and bookings'
            };
            
            // Function to update active nav link
            function updateActiveNav(page) {
                navLinks.forEach(link => {
                    if (link.getAttribute('data-page') === page) {
                        link.classList.add('active');
                    } else {
                        link.classList.remove('active');
                    }
                });
            }
            
            // Function to load page content
            function loadPage(page) {
                // Show loading spinner
                loadingSpinner.style.display = 'block';
                contentContainer.style.opacity = '0.5';
                
                // Update URL without reload
                const url = new URL(window.location);
                url.searchParams.set('page', page);
                window.history.pushState({page: page}, '', url);
                
                // Update page title and welcome text
                pageTitle.textContent = pageTitles[page] || 'Manager Dashboard';
                welcomeText.innerHTML = welcomeTexts[page] || pageTitles[page] || 'Manager Dashboard';
                
                // Update active nav
                updateActiveNav(page);
                
                // Load content via AJAX
                const xhr = new XMLHttpRequest();
                xhr.open('GET', `?page=${page}&ajax=1`, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        contentContainer.innerHTML = xhr.responseText;
                        
                        // Hide loading spinner
                        loadingSpinner.style.display = 'none';
                        contentContainer.style.opacity = '1';
                        
                        // Update header quick action button
                        updateQuickActionButton(page);
                        
                        // Re-initialize any scripts in the loaded content
                        initializeLoadedContent();
                    } else {
                        contentContainer.innerHTML = `
                            <div class="empty-state" style="text-align: center; padding: 40px 20px; color: var(--gray);">
                                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                                <h3>Error Loading Page</h3>
                                <p>Could not load the requested content. Please try again.</p>
                                <a href="?page=dashboard" style="color: var(--primary); text-decoration: none; font-weight: 500; margin-top: 10px; display: inline-block;">Return to Dashboard →</a>
                            </div>
                        `;
                        loadingSpinner.style.display = 'none';
                        contentContainer.style.opacity = '1';
                    }
                };
                
                xhr.onerror = function() {
                    contentContainer.innerHTML = `
                        <div class="empty-state" style="text-align: center; padding: 40px 20px; color: var(--gray);">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.5;"></i>
                            <h3>Network Error</h3>
                            <p>Please check your connection and try again.</p>
                            <a href="?page=dashboard" style="color: var(--primary); text-decoration: none; font-weight: 500; margin-top: 10px; display: inline-block;">Return to Dashboard →</a>
                        </div>
                    `;
                    loadingSpinner.style.display = 'none';
                    contentContainer.style.opacity = '1';
                };
                
                xhr.send();
            }
            
            // Function to update quick action button based on page
            function updateQuickActionButton(page) {
                const headerActions = document.querySelector('.header-actions');
                let quickActionHtml = '';
                
                if (page === 'dashboard') {
                    quickActionHtml = '<a href="?page=list_hotel" class="quick-action-btn" data-page="list_hotel"><i class="fas fa-plus"></i> Add Hotel</a>';
                } else if (page === 'view_hotels') {
                    quickActionHtml = '<a href="?page=list_hotel" class="quick-action-btn" data-page="list_hotel"><i class="fas fa-plus"></i> Add New Hotel</a>';
                } else if (page === 'view_rooms') {
                    quickActionHtml = '<a href="?page=create_room" class="quick-action-btn" data-page="create_room"><i class="fas fa-plus"></i> Add Rooms</a>';
                }
                
                // Replace quick action button
                const dateTimeDiv = document.querySelector('.date-time');
                if (quickActionHtml) {
                    headerActions.innerHTML = '';
                    headerActions.appendChild(dateTimeDiv);
                    headerActions.innerHTML += quickActionHtml;
                } else {
                    headerActions.innerHTML = '';
                    headerActions.appendChild(dateTimeDiv);
                }
                
                // Add event listener to new quick action button
                const newQuickActionBtn = headerActions.querySelector('.quick-action-btn');
                if (newQuickActionBtn) {
                    newQuickActionBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const targetPage = this.getAttribute('data-page') || this.getAttribute('href').split('=')[1];
                        loadPage(targetPage);
                    });
                }
            }
            
            // Function to initialize content after load
            function initializeLoadedContent() {
                // Re-attach event listeners to any new links in the loaded content
                const newLinks = contentContainer.querySelectorAll('a[data-page], .quick-action-btn');
                newLinks.forEach(link => {
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        const targetPage = this.getAttribute('data-page') || this.getAttribute('href').split('=')[1];
                        if (targetPage) {
                            loadPage(targetPage);
                        }
                    });
                });
            }
            
            // Add click event to nav links
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const page = this.getAttribute('data-page');
                    loadPage(page);
                });
            });
            
            // Add click event to quick action buttons
            quickActionBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    if (this.getAttribute('href') && this.getAttribute('href').includes('?page=')) {
                        e.preventDefault();
                        const page = this.getAttribute('href').split('=')[1];
                        loadPage(page);
                    }
                });
            });
            
            // Handle browser back/forward buttons
            window.addEventListener('popstate', function(e) {
                const urlParams = new URLSearchParams(window.location.search);
                const page = urlParams.get('page') || 'dashboard';
                loadPage(page);
            });
            
            // Initialize with current page
            updateActiveNav('<?php echo $page; ?>');
        });
    </script>
</body>
</html>