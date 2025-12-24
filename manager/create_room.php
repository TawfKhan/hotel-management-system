<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

$manager_id = $_SESSION['user_id'];

// Fetch manager's approved hotels for selection
$stmt = $pdo->prepare("SELECT id, name FROM hotels WHERE manager_id = ? AND status = 'approved' ORDER BY name");
$stmt->execute([$manager_id]);
$hotels = $stmt->fetchAll();

if (empty($hotels)) {
    $error = "You have no approved hotels. Please list and get a hotel approved first.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $hotel_id = intval($_POST['hotel_id']);
    $room_type = trim($_POST['room_type']);
    $price = floatval($_POST['price']);
    $amenities = trim($_POST['amenities']);
    $description = trim($_POST['description']);

    // Validate
    if ($hotel_id <= 0) {
        $error = "Please select a hotel.";
    } elseif (empty($room_type)) {
        $error = "Room type is required.";
    } elseif ($price <= 0) {
        $error = "Price must be greater than 0.";
    } else {
        // Insert room
        $stmt = $pdo->prepare("INSERT INTO rooms (hotel_id, room_type, price, amenities, description, availability) 
                               VALUES (?, ?, ?, ?, ?, 'available')");
        $stmt->execute([$hotel_id, $room_type, $price, $amenities, $description]);
        $room_id = $pdo->lastInsertId();

        // Create room image directory
        $room_dir = "../uploads/rooms/$room_id/";
        if (!is_dir($room_dir)) mkdir($room_dir, 0777, true);

        // Upload room images (up to 6)
        for ($i = 1; $i <= 6; $i++) {
            if (isset($_FILES["room_image$i"]) && $_FILES["room_image$i"]['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES["room_image$i"]['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $filename = "room_$i." . $ext;
                    move_uploaded_file($_FILES["room_image$i"]['tmp_name'], $room_dir . $filename);
                }
            }
        }

        $message = "<div class='success-message'>Room created successfully with images!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Room - Hotel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            background: white;
            padding: 50px;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 800px;
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 40px;
            font-size: 2.5em;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #34495e;
        }
        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            box-sizing: border-box;
        }
        textarea {
            height: 120px;
            resize: vertical;
        }
        select {
            height: 50px;
        }
        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .image-upload {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            transition: border-color 0.3s;
        }
        .image-upload:hover {
            border-color: #3498db;
        }
        .image-upload input {
            margin-top: 10px;
        }
        button {
            background: #27ae60;
            color: white;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        button:hover {
            background: #219a52;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            font-size: 1.2em;
            margin: 20px 0;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 1px solid #f5c6cb;
        }
        .back-link {
            text-align: center;
            margin-top: 40px;
            font-size: 1.1em;
        }
        .back-link a {
            color: #3498db;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add New Room to Your Hotel</h2>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($hotels)): ?>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Select Hotel *</label>
                <select name="hotel_id" required>
                    <option value="">-- Choose an approved hotel --</option>
                    <?php foreach ($hotels as $hotel): ?>
                        <option value="<?php echo $hotel['id']; ?>"><?php echo htmlspecialchars($hotel['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Room Type *</label>
                <input type="text" name="room_type" required placeholder="e.g., Deluxe Suite, Standard Room">
            </div>

            <div class="form-group">
                <label>Price per Night (USD) *</label>
                <input type="number" name="price" step="0.01" required placeholder="150.00">
            </div>

            <div class="form-group">
                <label>Amenities (comma separated)</label>
                <textarea name="amenities" placeholder="WiFi, Air Conditioning, Mini Bar, Balcony, etc."></textarea>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Describe the room features, view, size, etc."></textarea>
            </div>

            <h3>Room Images (up to 6 recommended)</h3>
            <div class="image-grid">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="image-upload">
                        <p>Image <?php echo $i; ?></p>
                        <input type="file" name="room_image<?php echo $i; ?>" accept="image/*">
                    </div>
                <?php endfor; ?>
            </div>

            <button type="submit">Create Room</button>
        </form>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>