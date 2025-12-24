<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

// Handle Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['action']; // 'approved', 'cancelled'

    if (!in_array($new_status, ['approved', 'cancelled'])) {
        $error = "Invalid status.";
    } else {
        // Update booking status
        $update_stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $update_stmt->execute([$new_status, $booking_id]);

        // If approved, mark room as booked
        if ($new_status === 'approved') {
            $room_stmt = $pdo->prepare("UPDATE rooms r JOIN bookings b ON r.id = b.room_id SET r.availability = 'booked' WHERE b.id = ?");
            $room_stmt->execute([$booking_id]);
        } elseif ($new_status === 'cancelled') {
            // Optional: make room available again
            $room_stmt = $pdo->prepare("UPDATE rooms r JOIN bookings b ON r.id = b.room_id SET r.availability = 'available' WHERE b.id = ?");
            $room_stmt->execute([$booking_id]);
        }

        $message = "Booking status updated to " . ucfirst($new_status) . ".";
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);

    // Optional: make room available on delete
    $room_stmt = $pdo->prepare("UPDATE rooms r JOIN bookings b ON r.id = b.room_id SET r.availability = 'available' WHERE b.id = ?");
    $room_stmt->execute([$delete_id]);

    $delete_stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $delete_stmt->execute([$delete_id]);
    $message = "Booking deleted successfully.";
}

// Fetch all bookings with details
$stmt = $pdo->prepare("
    SELECT b.*, 
           r.room_type, 
           h.name AS hotel_name,
           u.username AS customer_username,
           u.name AS customer_name,
           u.email AS customer_email
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN hotels h ON r.hotel_id = h.id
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Bookings Management - Admin Panel</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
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
            font-size: 2.8em;
        }
        .subtitle {
            color: #7f8c8d;
            font-size: 1.3em;
        }
        .message {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }
        .booking-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(600px, 1fr));
            gap: 30px;
        }
        .booking-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .booking-card:hover {
            transform: translateY(-8px);
        }
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        .booking-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.8em;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            color: white;
        }
        .status-pending { background: #f39c12; }
        .status-approved { background: #27ae60; }
        .status-cancelled { background: #e74c3c; }
        .booking-info {
            margin-bottom: 20px;
        }
        .booking-info p {
            margin: 10px 0;
            color: #34495e;
        }
        .booking-info strong {
            color: #2c3e50;
        }
        .proof-link {
            margin: 20px 0;
        }
        .proof-link a {
            color: #3498db;
            font-weight: 500;
            text-decoration: none;
        }
        .proof-link a:hover {
            text-decoration: underline;
        }
        .actions {
            margin-top: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        .action-btn {
            background: #3498db;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
        }
        .action-btn:hover {
            background: #2980b9;
        }
        .approve-btn {
            background: #27ae60;
        }
        .approve-btn:hover {
            background: #219a52;
        }
        .cancel-btn {
            background: #e67e22;
        }
        .cancel-btn:hover {
            background: #d35400;
        }
        .delete-btn {
            background: #e74c3c;
        }
        .delete-btn:hover {
            background: #c0392b;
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
            <h1>All Bookings Management</h1>
            <p class="subtitle">View and manage all bookings across the system</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <div class="no-bookings">
                <p>No bookings found in the system.</p>
            </div>
        <?php else: ?>
            <div class="booking-grid">
                <?php foreach ($bookings as $booking): ?>
                    <div class="booking-card">
                        <div class="booking-header">
                            <h3>Booking #<?php echo $booking['id']; ?></h3>
                            <span class="status-badge status-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>

                        <div class="booking-info">
                            <p><strong>Customer:</strong> <?php echo htmlspecialchars($booking['customer_name'] ?: $booking['customer_username']); ?> (<?php echo htmlspecialchars($booking['customer_email']); ?>)</p>
                            <p><strong>Hotel:</strong> <?php echo htmlspecialchars($booking['hotel_name']); ?></p>
                            <p><strong>Room Type:</strong> <?php echo htmlspecialchars($booking['room_type']); ?></p>
                            <p><strong>Dates:</strong> <?php echo date('M j, Y', strtotime($booking['check_in'])); ?> → <?php echo date('M j, Y', strtotime($booking['check_out'])); ?></p>
                            <p><strong>Cost:</strong> $<?php echo number_format($booking['cost'], 2); ?></p>
                            <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($booking['payment_method']); ?></p>
                        </div>

                        <div class="proof-link">
                            <strong>Payment Proof:</strong><br>
                            <?php if ($booking['payment_proof']): ?>
                                <a href="../<?php echo htmlspecialchars($booking['payment_proof']); ?>" target="_blank">View Payment Proof</a>
                            <?php else: ?>
                                No proof uploaded
                            <?php endif; ?>
                        </div>

                        <div class="actions">
                            <?php if ($booking['status'] === 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="action" value="approved" class="action-btn approve-btn">Approve</button>
                                    <button type="submit" name="action" value="cancelled" class="action-btn cancel-btn">Cancel</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" onsubmit="return confirm('Permanently delete this booking?');">
                                <input type="hidden" name="delete_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" class="action-btn delete-btn">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Admin Dashboard</a>
        </div>
    </div>
</body>
</html>