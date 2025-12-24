<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$manager_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle instant approval
if (isset($_GET['approve']) && isset($_GET['booking_id'])) {
    $booking_id = intval($_GET['booking_id']);

    // Verify this booking belongs to manager's hotel
    $verify_stmt = $pdo->prepare("
        SELECT b.id 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN hotels h ON r.hotel_id = h.id
        WHERE b.id = ? AND h.manager_id = ? AND b.status = 'pending'
    ");
    $verify_stmt->execute([$booking_id, $manager_id]);
    if ($verify_stmt->fetch()) {
        $approve_stmt = $pdo->prepare("UPDATE bookings SET status = 'approved' WHERE id = ?");
        $approve_stmt->execute([$booking_id]);
        $message = "Booking #$booking_id has been approved successfully!";
    } else {
        $error = "Invalid or unauthorized booking.";
    }
}

// Fetch all pending bookings for this manager's hotels
$stmt = $pdo->prepare("
    SELECT 
        b.id AS booking_id,
        b.check_in,
        b.check_out,
        b.total_cost,
        b.payment_proof,
        b.sent_at,
        u.name AS customer_name,
        u.email AS customer_email,
        r.room_type,
        h.name AS hotel_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
    WHERE h.manager_id = ? AND b.status = 'pending'
    ORDER BY b.sent_at DESC
");
$stmt->execute([$manager_id]);
$pending_bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Bookings - Manager Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #fff;
        }
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
        }
        header {
            text-align: center;
            margin-bottom: 50px;
        }
        h1 {
            font-size: 3.2em;
            font-weight: 700;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.4em;
            opacity: 0.9;
        }
        .alert {
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            font-size: 1.3em;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        .success-alert { background: rgba(39, 174, 96, 0.3); }
        .error-alert { background: rgba(231, 76, 60, 0.3); }
        .bookings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        .booking-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.25);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.4s;
        }
        .booking-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.35);
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(255,255,255,0.3);
        }
        .booking-id {
            font-size: 1.8em;
            font-weight: 700;
        }
        .hotel-name {
            font-size: 1.4em;
            opacity: 0.9;
        }
        .booking-details {
            margin: 20px 0;
            line-height: 1.8;
            font-size: 1.2em;
        }
        .customer-info {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 16px;
            margin: 20px 0;
        }
        .proof-link {
            display: block;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 15px;
            border-radius: 16px;
            text-align: center;
            text-decoration: none;
            font-weight: 600;
            margin: 20px 0;
            transition: all 0.3s;
        }
        .proof-link:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-3px);
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
            flex-wrap: wrap;
        }
        .btn {
            flex: 1;
            padding: 16px;
            border: none;
            border-radius: 30px;
            font-size: 1.2em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.4s;
            min-width: 180px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }
        .btn-approve {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }
        .btn-approve:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(39,174,96,0.4);
        }
        .btn-message {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            color: white;
        }
        .btn-message:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(155,89,182,0.4);
        }
        .no-bookings {
            text-align: center;
            padding: 100px 20px;
            font-size: 1.8em;
            opacity: 0.8;
        }
        .back-link {
            text-align: center;
            margin: 80px 0 40px;
        }
        .back-link a {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 18px 50px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.4em;
            transition: all 0.4s;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .back-link a:hover {
            background: rgba(255,255,255,0.35);
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Pending Booking Requests</h1>
            <p class="subtitle">Review and approve customer bookings</p>
        </header>

        <?php if ($message): ?>
            <div class="alert success-alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error-alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($pending_bookings)): ?>
            <div class="no-bookings">
                <p>No pending bookings at the moment.</p>
                <p>All clear! 🎉</p>
            </div>
        <?php else: ?>
            <div class="bookings-grid">
                <?php foreach ($pending_bookings as $booking): ?>
                    <div class="booking-card">
                        <div class="booking-header">
                            <div>
                                <div class="booking-id">Booking #<?php echo $booking['booking_id']; ?></div>
                                <div class="hotel-name"><?php echo htmlspecialchars($booking['hotel_name']); ?></div>
                            </div>
                        </div>

                        <div class="booking-details">
                            <strong>Customer:</strong> <?php echo htmlspecialchars($booking['customer_name']); ?><br>
                            <strong>Email:</strong> <?php echo htmlspecialchars($booking['customer_email']); ?><br>
                            <strong>Room:</strong> <?php echo htmlspecialchars($booking['room_type']); ?><br>
                            <strong>Check-in:</strong> <?php echo date('M j, Y', strtotime($booking['check_in'])); ?><br>
                            <strong>Check-out:</strong> <?php echo date('M j, Y', strtotime($booking['check_out'])); ?><br>
                            <strong>Total Cost:</strong> $<?php echo number_format($booking['total_cost'], 2); ?><br>
                            <strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($booking['sent_at'])); ?>
                        </div>

                        <?php if ($booking['payment_proof']): ?>
                            <a href="../<?php echo htmlspecialchars($booking['payment_proof']); ?>" target="_blank" class="proof-link">
                                📄 View Payment Proof
                            </a>
                        <?php else: ?>
                            <p style="color:#f39c12; font-weight:bold;">No payment proof uploaded</p>
                        <?php endif; ?>

                        <div class="action-buttons">
                            <a href="?approve=1&booking_id=<?php echo $booking['booking_id']; ?>" 
                               class="btn btn-approve"
                               onclick="return confirm('Approve this booking? Customer will be notified.')">
                                ✅ Approve Booking
                            </a>
                            <a href="messages.php" 
                               class="btn btn-message"
                               onclick="sessionStorage.setItem('bookingContext', 'Booking #<?php echo $booking['booking_id']; ?> - <?php echo htmlspecialchars($booking['customer_name']); ?>');">
                                ✉️ Message Customer
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Manager Dashboard</a>
        </div>
    </div>
</body>
</html>