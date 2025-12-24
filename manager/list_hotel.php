<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price_per_night = floatval($_POST['price_per_night']);
    $map_location = trim($_POST['map_location']);
    $cbe_account = trim($_POST['cbe_account']);
    $boa_account = trim($_POST['boa_account']);
    $awash_account = trim($_POST['awash_account']);
    $coop_account = trim($_POST['coop_account']);

    if (!$name || $price_per_night <= 0 || !$map_location) {
        $error = "Please fill all required hotel fields correctly.";
    } else {
        $manager_id = $_SESSION['user_id'];

        // Insert hotel
        $stmt = $pdo->prepare("INSERT INTO hotels (manager_id, name, description, price_per_night, map_location, cbe_account, boa_account, awash_account, coop_account, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$manager_id, $name, $description, $price_per_night, $map_location, $cbe_account, $boa_account, $awash_account, $coop_account]);
        $hotel_id = $pdo->lastInsertId();

        // Create hotel image directory
        $hotel_dir = "../uploads/hotels/$hotel_id/";
        if (!is_dir($hotel_dir)) mkdir($hotel_dir, 0777, true);

        // Upload hotel images (up to 6)
        $hotel_images = [];
        for ($i = 1; $i <= 6; $i++) {
            if (isset($_FILES["hotel_image$i"]) && $_FILES["hotel_image$i"]['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES["hotel_image$i"]['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $filename = "hotel_$i." . $ext;
                    move_uploaded_file($_FILES["hotel_image$i"]['tmp_name'], $hotel_dir . $filename);
                    $hotel_images[] = $hotel_dir . $filename;
                }
            }
        }

        // Process rooms
        $room_count = count($_POST['room_type'] ?? []);
        if ($room_count == 0) {
            $error = "At least one room is required.";
        } else {
            for ($i = 0; $i < $room_count; $i++) {
                $room_type = trim($_POST['room_type'][$i]);
                $room_price = floatval($_POST['room_price'][$i]);
                $amenities = trim($_POST['room_amenities'][$i]);
                $room_desc = trim($_POST['room_description'][$i]);

                if ($room_type && $room_price > 0) {
                    $stmt = $pdo->prepare("INSERT INTO rooms (hotel_id, room_type, price, amenities, description, availability) 
                                           VALUES (?, ?, ?, ?, ?, 'available')");
                    $stmt->execute([$hotel_id, $room_type, $room_price, $amenities, $room_desc]);
                    $room_id = $pdo->lastInsertId();

                    // Create room image directory
                    $room_dir = "../uploads/rooms/$room_id/";
                    if (!is_dir($room_dir)) mkdir($room_dir, 0777, true);

                    // Upload room images
                    for ($j = 1; $j <= 4; $j++) {
                        $field = "room_image_{$i}_$j";
                        if (isset($_FILES[$field]) && $_FILES[$field]['error'] == 0) {
                            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                                $filename = "room_$j." . $ext;
                                move_uploaded_file($_FILES[$field]['tmp_name'], $room_dir . $filename);
                            }
                        }
                    }
                }
            }

            if (empty($error)) {
                $message = "<div class='success-message'>Hotel and rooms listed successfully with images!<br>Awaiting admin approval.</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List New Hotel - Hotel Management System</title>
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
            max-width: 900px;
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 40px;
            font-size: 2.5em;
        }
        .section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }
        .section h3 {
            color: #3498db;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
            margin-top: 0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #34495e;
        }
        input[type="text"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        textarea {
            height: 100px;
            resize: vertical;
        }
        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }
        .image-upload {
            border: 2px dashed #ddd;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            background: #f8f9fa;
        }
        .image-upload input {
            margin-top: 10px;
        }
        button {
            background: #3498db;
            color: white;
            padding: 16px 30px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        button:hover {
            background: #2980b9;
        }
        .add-room-btn {
            background: #27ae60;
            margin: 20px 0;
        }
        .add-room-btn:hover {
            background: #219a52;
        }
        .room-section {
            background: #f0f8ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px dashed #3498db;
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
            margin-top: 30px;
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
        <h2>List a New Hotel</h2>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <!-- Hotel Details -->
            <div class="section">
                <h3>Hotel Information</h3>
                <div class="form-group">
                    <label>Hotel Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Grand Addis Hotel">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe your hotel..."></textarea>
                </div>
                <div class="form-group">
                    <label>Base Price per Night (USD) *</label>
                    <input type="number" name="price_per_night" step="0.01" required placeholder="100.00">
                </div>
                <div class="form-group">
                    <label>Google Maps Link *</label>
                    <input type="text" name="map_location" required placeholder="https://maps.google.com/...">
                </div>

                <h4>Hotel Images (up to 6 recommended)</h4>
                <div class="image-grid">
                    <?php for ($i = 1; $i <= 6; $i++): ?>
                        <div class="image-upload">
                            <p>Image <?php echo $i; ?></p>
                            <input type="file" name="hotel_image<?php echo $i; ?>" accept="image/*">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Bank Accounts -->
            <div class="section">
                <h3>Bank Account Details (for payments)</h3>
                <div class="form-group">
                    <label>CBE Account</label>
                    <input type="text" name="cbe_account" placeholder="Account number">
                </div>
                <div class="form-group">
                    <label>BOA Account</label>
                    <input type="text" name="boa_account" placeholder="Account number">
                </div>
                <div class="form-group">
                    <label>Awash Bank Account</label>
                    <input type="text" name="awash_account" placeholder="Account number">
                </div>
                <div class="form-group">
                    <label>Coop Bank Account</label>
                    <input type="text" name="coop_account" placeholder="Account number">
                </div>
            </div>

            <!-- Rooms -->
            <div class="section">
                <h3>Add Rooms (at least one required)</h3>
                <div id="rooms-container">
                    <div class="room-section">
                        <div class="form-group">
                            <label>Room Type *</label>
                            <input type="text" name="room_type[]" required placeholder="e.g., Deluxe Suite">
                        </div>
                        <div class="form-group">
                            <label>Price per Night (USD) *</label>
                            <input type="number" name="room_price[]" step="0.01" required placeholder="150.00">
                        </div>
                        <div class="form-group">
                            <label>Amenities</label>
                            <textarea name="room_amenities[]" placeholder="WiFi, TV, Mini-bar, etc."></textarea>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="room_description[]" placeholder="Describe the room..."></textarea>
                        </div>

                        <h5>Room Images (up to 4)</h5>
                        <div class="image-grid">
                            <?php for ($j = 1; $j <= 4; $j++): ?>
                                <div class="image-upload">
                                    <p>Image <?php echo $j; ?></p>
                                    <input type="file" name="room_image_0_<?php echo $j; ?>" accept="image/*">
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <button type="button" class="add-room-btn" onclick="addRoomField()">+ Add Another Room</button>
            </div>

            <button type="submit">Submit Hotel for Approval</button>
        </form>

        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>

    <script>
        let roomIndex = 1;
        function addRoomField() {
            const container = document.getElementById('rooms-container');
            const template = container.querySelector('.room-section');
            const newRoom = template.cloneNode(true);

            // Clear values
            newRoom.querySelectorAll('input, textarea').forEach(el => el.value = '');

            // Update image input names
            newRoom.querySelectorAll('input[type="file"]').forEach((input, idx) => {
                input.name = input.name.replace(/room_image_0_/, `room_image_${roomIndex}_`);
            });

            container.appendChild(newRoom);
            roomIndex++;
        }
    </script>
</body>
</html>