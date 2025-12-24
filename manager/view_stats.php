<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    header('Location: ../login.php');
    exit();
}

// Statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) AS total_bookings,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) AS confirmed,
        SUM(total_cost) AS total_revenue
    FROM bookings
")->fetch();

// Booking history
$stmt = $pdo->prepare("
    SELECT b.*, r.room_type, u.name AS customer_name 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    JOIN users u ON b.user_id = u.id 
    ORDER BY b.id DESC
");
$stmt->execute();
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Statistics & History</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 30px;
        }
        header {
            text-align: center;
            margin-bottom: 50px;
        }
        h1 {
            color: #2c3e50;
            font-size: 3em;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        th, td {
            padding: 20px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #3498db;
            color: white;
            font-weight: bold;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .stat-table td:first-child {
            font-weight: bold;
            color: #34495e;
        }
        .no-bookings {
            text-align: center;
            padding: 80px;
            color: #95a5a6;
            font-size: 1.5em;
        }
        .back-link {
            text-align: center;
            margin-top: 60px;
        }
        .back-link a {
            background: #3498db;
            color: white;
            padding: 16px 40px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.2em;
        }
        .back-link a:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Booking Statistics & History</h1>
        </header>

        <h2>Visitor Statistics</h2>
        <table class="stat-table">
            <tr><th>Total Bookings</th><td><?php echo $stats['total_bookings']; ?></td></tr>
            <tr><th>Confirmed Bookings</th><td><?php echo $stats['confirmed']; ?></td></tr>
            <tr><th>Total Revenue</th><td>$<?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></td></tr>
        </table>
        
        <h2>Booking History</h2>
        <?php if (empty($bookings)): ?>
            <div class="no-bookings">
                <p>No bookings yet.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Room Type</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Cost</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?php echo $b['id']; ?></td>
                        <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($b['room_type']); ?></td>
                        <td><?php echo $b['check_in']; ?></td>
                        <td><?php echo $b['check_out']; ?></td>
                        <td>$<?php echo number_format($b['total_cost'], 2); ?></td>
                        <td><?php echo ucfirst($b['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>