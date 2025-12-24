<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $room_type = trim($_POST['room_type']);
    $price = floatval($_POST['price']);
    $amenities = trim($_POST['amenities']);
    $description = trim($_POST['description']);
    $availability = $_POST['availability'];
    $hotel_id = intval($_POST['hotel_id']);

    // Upload directory for room images
    $upload_dir = '../uploads/rooms/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $images = [];

    // Handle multiple image uploads
    if (isset($_FILES['room_images']) && !empty($_FILES['room_images']['name'][0])) {
        foreach ($_FILES['room_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['room_images']['error'][$key] == 0) {
                $ext = strtolower(pathinfo($_FILES['room_images']['name'][$key], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $file_name = time() . '_room_' . uniqid() . '.' . $ext;
                    $target = $upload_dir . $file_name;
                    if (move_uploaded_file($tmp_name, $target)) {
                        $images[] = $target;
                    }
                }
            }
        }
    }

    if ($action === 'create') {
        $insert_stmt = $pdo->prepare("
            INSERT INTO rooms (room_type, price, amenities, description, availability, hotel_id) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert_stmt->execute([$room_type, $price, $amenities, $description, $availability, $hotel_id]);
        $room_id = $pdo->lastInsertId();

        // Create room image folder and move images
        $room_dir = $upload_dir . $room_id . '/';
        if (!is_dir($room_dir)) mkdir($room_dir, 0777, true);
        foreach ($images as $img) {
            rename($img, $room_dir . basename($img));
        }

        $message = "Room created successfully.";
    } elseif ($action === 'update' && isset($_POST['room_id'])) {
        $room_id = intval($_POST['room_id']);

        $update_stmt = $pdo->prepare("
            UPDATE rooms 
            SET room_type = ?, price = ?, amenities = ?, description = ?, availability = ?, hotel_id = ?
            WHERE id = ?
        ");
        $update_stmt->execute([$room_type, $price, $amenities, $description, $availability, $hotel_id, $room_id]);

        // Add new images
        $room_dir = $upload_dir . $room_id . '/';
        if (!is_dir($room_dir)) mkdir($room_dir, 0777, true);
        foreach ($images as $img) {
            rename($img, $room_dir . basename($img));
        }

        $message = "Room updated successfully.";
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);

    // Delete room folder and contents
    $room_dir = '../uploads/rooms/' . $delete_id . '/';
    if (is_dir($room_dir)) {
        array_map('unlink', glob($room_dir . '*'));
        rmdir($room_dir);
    }

    $delete_stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
    $delete_stmt->execute([$delete_id]);
    $message = "Room deleted successfully.";
}

// Fetch all rooms with hotel info
$stmt = $pdo->prepare("
    SELECT r.*, h.name AS hotel_name
    FROM rooms r
    JOIN hotels h ON r.hotel_id = h.id
    ORDER BY h.name, r.room_type
");
$stmt->execute();
$rooms = $stmt->fetchAll();

// Fetch all approved hotels for dropdown
$hotel_stmt = $pdo->prepare("SELECT id, name FROM hotels WHERE status = 'approved' ORDER BY name");
$hotel_stmt->execute();
$hotels = $hotel_stmt->fetchAll();

// Get room for edit if requested
$edit_room = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $edit_stmt->execute([$edit_id]);
    $edit_room = $edit_stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Rooms Management - Admin Panel</title>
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
        .form-container {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 50px;
        }
        .form-container form {
            display: grid;
            gap: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group label {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 10px;
        }
        .form-group input, .form-group select, .form-group textarea {
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
        }
        .submit-btn {
            background: #3498db;
            color: white;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
        }
        .submit-btn:hover {
            background: #2980b9;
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
        .room-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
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
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        .room-header h3 {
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
        .status-available { background: #27ae60; }
        .status-booked { background: #e74c3c; }
        .room-info {
            margin-bottom: 20px;
        }
        .room-info p {
            margin: 10px 0;
            color: #34495e;
        }
        .room-info strong {
            color: #2c3e50;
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
            margin-top: 20px;
            display: flex;
            gap: 15px;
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
            <h1>All Rooms Management</h1>
            <p class="subtitle">Full CRUD operations for all rooms in the system</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Create/Update Form -->
        <div class="form-container">
            <h2><?php echo $edit_room ? 'Edit Room' : 'Add New Room'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $edit_room ? 'update' : 'create'; ?>">
                <?php if ($edit_room): ?>
                    <input type="hidden" name="room_id" value="<?php echo $edit_room['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Room Type *</label>
                    <input type="text" name="room_type" value="<?php echo htmlspecialchars($edit_room['room_type'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Price per Night ($)*</label>
                    <input type="number" name="price" step="0.01" value="<?php echo $edit_room['price'] ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Amenities (comma separated)</label>
                    <textarea name="amenities" rows="3"><?php echo htmlspecialchars($edit_room['amenities'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?php echo htmlspecialchars($edit_room['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Availability *</label>
                    <select name="availability" required>
                        <option value="available" <?php echo ($edit_room && $edit_room['availability'] === 'available') ? 'selected' : ''; ?>>Available</option>
                        <option value="booked" <?php echo ($edit_room && $edit_room['availability'] === 'booked') ? 'selected' : ''; ?>>Booked</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Hotel *</label>
                    <select name="hotel_id" required>
                        <option value="">-- Select Hotel --</option>
                        <?php foreach ($hotels as $hotel): ?>
                            <option value="<?php echo $hotel['id']; ?>" <?php echo ($edit_room && $edit_room['hotel_id'] == $hotel['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($hotel['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Room Images (Multiple - JPG/PNG/GIF)</label>
                    <input type="file" name="room_images[]" accept="image/*" multiple>
                    <?php if ($edit_room): ?>
                        <p><strong>Current Images:</strong></p>
                        <?php 
                        $room_dir = '../uploads/rooms/' . $edit_room['id'] . '/';
                        $existing_images = glob($room_dir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                        if (!empty($existing_images)): 
                            foreach ($existing_images as $img): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" style="width:150px; height:100px; object-fit:cover; margin:5px; border-radius:8px;">
                            <?php endforeach;
                        else: ?>
                            <p>No images uploaded yet.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <button type="submit" class="submit-btn"><?php echo $edit_room ? 'Update Room' : 'Create Room'; ?></button>
            </form>
        </div>

        <!-- Room Grid -->
        <?php if (empty($rooms)): ?>
            <div class="no-rooms">
                <p>No rooms found in the system.</p>
                <p>Add a new room above.</p>
            </div>
        <?php else: ?>
            <div class="room-grid">
                <?php foreach ($rooms as $room): ?>
                    <div class="room-card">
                        <div class="room-header">
                            <h3><?php echo htmlspecialchars($room['room_type']); ?></h3>
                            <span class="status-badge status-<?php echo $room['availability']; ?>">
                                <?php echo ucfirst($room['availability']); ?>
                            </span>
                        </div>

                        <div class="room-info">
                            <p><strong>Hotel:</strong> <?php echo htmlspecialchars($room['hotel_name']); ?></p>
                            <p><strong>Price/Night:</strong> $<?php echo number_format($room['price'], 2); ?></p>
                            <p><strong>Amenities:</strong><br><?php echo nl2br(htmlspecialchars($room['amenities'] ?: '—')); ?></p>
                            <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($room['description'] ?: '—')); ?></p>
                        </div>

                        <strong>Room Images:</strong>
                        <div class="room-images">
                            <?php 
                            $room_dir = '../uploads/rooms/' . $room['id'] . '/';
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
                            <a href="?edit=<?php echo $room['id']; ?>" class="action-btn">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this room and all its images?');">
                                <input type="hidden" name="delete_id" value="<?php echo $room['id']; ?>">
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