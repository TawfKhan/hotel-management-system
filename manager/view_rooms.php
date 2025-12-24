<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Handle delete (secure with POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_room_id'])) {
    $room_id = intval($_POST['delete_room_id']);

    // Verify ownership if manager
    if ($role === 'manager') {
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM rooms r
            JOIN hotels h ON r.hotel_id = h.id
            WHERE r.id = ? AND h.manager_id = ?
        ");
        $check_stmt->execute([$room_id, $user_id]);
        if ($check_stmt->fetchColumn() == 0) {
            $error = "Invalid room.";
        } else {
            $delete_stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
            $delete_stmt->execute([$room_id]);
            $message = "Room deleted successfully.";
        }
    } else {
        $delete_stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
        $delete_stmt->execute([$room_id]);
        $message = "Room deleted successfully.";
    }
}

// Fetch rooms
if ($role === 'manager') {
    $stmt = $pdo->prepare("
        SELECT r.*, h.name AS hotel_name
        FROM rooms r
        JOIN hotels h ON r.hotel_id = h.id
        WHERE h.manager_id = ?
        ORDER BY h.name, r.room_type
    ");
    $stmt->execute([$user_id]);
} else { // Admin
    $stmt = $pdo->prepare("
        SELECT r.*, h.name AS hotel_name
        FROM rooms r
        JOIN hotels h ON r.hotel_id = h.id
        ORDER BY h.name, r.room_type
    ");
    $stmt->execute();
}
$rooms = $stmt->fetchAll();

// Group by hotel
$grouped_rooms = [];
foreach ($rooms as $room) {
    $grouped_rooms[$room['hotel_name']][] = $room;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View & Manage Rooms - Hotel Management System</title>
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
        .hotel-section {
            margin-bottom: 60px;
        }
        .hotel-section h2 {
            color: #3498db;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
            margin-bottom: 25px;
            font-size: 2em;
        }
        .rooms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 30px;
        }
        .room-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .room-card:hover {
            transform: translateY(-8px);
        }
        .room-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .room-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.8em;
        }
        .status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            color: white;
        }
        .status-available { background: #27ae60; }
        .status-booked { background: #e74c3c; }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .detail-item strong {
            color: #34495e;
        }
        .room-images {
            display: flex;
            overflow-x: auto;
            gap: 15px;
            margin: 20px 0;
            padding: 10px 0;
        }
        .room-images img {
            width: 200px;
            height: 140px;
            object-fit: cover;
            border-radius: 10px;
            flex-shrink: 0;
        }
        .no-images {
            color: #95a5a6;
            font-style: italic;
        }
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .action-btn {
            background: #3498db;
            color: white;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .action-btn:hover {
            background: #2980b9;
        }
        .delete-btn {
            background: #e74c3c;
        }
        .delete-btn:hover {
            background: #c0392b;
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
        .no-rooms {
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
            <h1>View & Manage Rooms</h1>
            <p class="subtitle">All rooms <?php echo $role === 'manager' ? 'in your hotels' : 'in the system'; ?> (grouped by hotel)</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <a href="create_room.php" class="action-btn" style="margin-bottom: 40px; display: inline-block;">➕ Add New Room</a>

        <?php if (empty($grouped_rooms)): ?>
            <div class="no-rooms">
                <p>No rooms found.</p>
                <p><?php echo $role === 'manager' ? 'Add rooms to your approved hotels.' : 'No rooms in the system yet.'; ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($grouped_rooms as $hotel_name => $hotel_rooms): ?>
                <div class="hotel-section">
                    <h2><?php echo htmlspecialchars($hotel_name); ?></h2>
                    <div class="rooms-grid">
                        <?php foreach ($hotel_rooms as $room): ?>
                            <div class="room-card">
                                <div class="room-header">
                                    <h3><?php echo htmlspecialchars($room['room_type']); ?></h3>
                                    <span class="status status-<?php echo $room['availability']; ?>"><?php echo ucfirst($room['availability']); ?></span>
                                </div>

                                <div class="details-grid">
                                    <div class="detail-item">
                                        <strong>Price/Night:</strong> $<?php echo number_format($room['price'], 2); ?>
                                    </div>
                                    <div class="detail-item">
                                        <strong>Amenities:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($room['amenities'] ?: 'No amenities listed.')); ?>
                                    </div>
                                    <div class="detail-item">
                                        <strong>Description:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($room['description'] ?: 'No description provided.')); ?>
                                    </div>
                                </div>

                                <strong>Room Images:</strong>
                                <div class="room-images">
                                    <?php 
                                    $room_dir = "../uploads/rooms/{$room['id']}/";
                                    $images = glob($room_dir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                                    if (!empty($images)): 
                                        foreach ($images as $img): ?>
                                            <img src="<?php echo htmlspecialchars($img); ?>" alt="Room Image">
                                        <?php endforeach; 
                                    else: ?>
                                        <div class="no-images">No images uploaded</div>
                                    <?php endif; ?>
                                </div>

                                <div class="actions">
                                    <a href="update_room.php?id=<?php echo $room['id']; ?>" class="action-btn">Update</a>
                                    <form method="POST" onsubmit="return confirm('Delete this room?');">
                                        <input type="hidden" name="delete_room_id" value="<?php echo $room['id']; ?>">
                                        <button type="submit" class="action-btn delete-btn">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>