<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all bookings for this customer with details
$stmt = $pdo->prepare("
    SELECT b.*, 
           h.name AS hotel_name,
           r.room_type,
           r.price AS room_price
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Booking History - Hotel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }
        header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }
        h1 {
            font-size: 3.5em;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.4em;
            margin-top: 10px;
            opacity: 0.9;
        }
        .bookings-container {
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        .no-bookings {
            text-align: center;
            padding: 80px 20px;
            color: #95a5a6;
            font-size: 1.6em;
        }
        .no-bookings p {
            margin: 20px 0;
        }
        .bookings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        .booking-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s;
            border: 2px solid transparent;
        }
        .booking-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: #667eea;
        }
        .booking-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 25px;
            text-align: center;
        }
        .booking-id {
            font-size: 1.4em;
            font-weight: 600;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: bold;
            margin-top: 10px;
            font-size: 1.1em;
        }
        .status-pending { background: rgba(243, 156, 18, 0.3); color: #f39c12; }
        .status-approved { background: rgba(39, 174, 96, 0.3); color: #27ae60; }
        .status-cancelled { background: rgba(231, 76, 60, 0.3); color: #e74c3c; }
        .booking-body {
            padding: 30px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px dashed #ddd;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #2c3e50;
        }
        .detail-value {
            color: #34495e;
            text-align: right;
        }
        .total-cost {
            font-size: 1.8em;
            font-weight: 700;
            color: #27ae60;
            text-align: center;
            margin: 20px 0;
        }
        .proof-link {
            text-align: center;
            margin: 20px 0;
        }
        .proof-link a {
            background: #3498db;
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .proof-link a:hover {
            background: #2980b9;
            transform: translateY(-3px);
        }
        .back-link {
            text-align: center;
            margin-top: 50px;
        }
        .back-link a {
            color: white;
            font-size: 1.3em;
            text-decoration: none;
            padding: 15px 40px;
            background: #34495e;
            border-radius: 15px;
            transition: all 0.3s;
        }
        .back-link a:hover {
            background: #2c3e50;
            transform: translateY(-3px);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>My Booking History</h1>
            <p class="subtitle">View all your past and upcoming bookings</p>
        </header>

        <div class="bookings-container">
            <?php if (empty($bookings)): ?>
                <div class="no-bookings">
                    <p>You haven't made any bookings yet.</p>
                    <p>Start exploring hotels and book your perfect stay!</p>
                    <a href="dashboard.php" style="color:#667eea; font-weight:600; text-decoration:underline;">Browse Available Hotels</a>
                </div>
            <?php else: ?>
                <div class="bookings-grid">
                    <?php foreach ($bookings as $booking): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div class="booking-id">Booking #<?php echo $booking['id']; ?></div>
                                <div class="status-badge status-<?php echo $booking['status']; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </div>
                            </div>
                            <div class="booking-body">
                                <div class="detail-row">
                                    <span class="detail-label">Hotel</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['hotel_name']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Room Type</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['room_type']); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Check-in</span>
                                    <span class="detail-value"><?php echo date('M j, Y', strtotime($booking['check_in'])); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Check-out</span>
                                    <span class="detail-value"><?php echo date('M j, Y', strtotime($booking['check_out'])); ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Payment Method</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['payment_method']); ?></span>
                                </div>
                                <div class="total-cost">
                                    Total: $<?php echo number_format($booking['total_cost'], 2); ?>
                                </div>
                                <?php if ($booking['payment_proof']): ?>
                                    <div class="proof-link">
                                        <a href="../<?php echo htmlspecialchars($booking['payment_proof']); ?>" target="_blank">
                                            View Payment Proof
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="back-link">
                <a href="dashboard.php">← Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>