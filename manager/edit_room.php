<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'manager'])) {
    header('Location: ../login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: view_rooms.php');
    exit();
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    header('Location: view_rooms.php');
    exit();
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_type = trim($_POST['room_type']);
    $price = floatval($_POST['price']);
    $amenities = trim($_POST['amenities']);
    $description = trim($_POST['description']);
    $availability = $_POST['availability'];

    if ($room_type && $price > 0) {
        $stmt = $pdo->prepare("UPDATE rooms SET room_type=?, price=?, amenities=?, description=?, availability=? WHERE id=?");
        $stmt->execute([$room_type, $price, $amenities, $description, $availability, $id]);
        $message = "<p style='color:green;'>Room updated successfully!</p>";
    } else {
        $message = "<p style='color:red;'>Please fill required fields correctly.</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Room #<?php echo $id; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container">
        <h2>Update Room Offering</h2>
        <?php echo $message; ?>
        <form method="POST">
            <label>Room Type *:</label><br>
            <input type="text" name="room_type" value="<?php echo htmlspecialchars($room['room_type']); ?>" required><br><br>
            
            <label>Price per Night *:</label><br>
            <input type="number" step="0.01" name="price" value="<?php echo $room['price']; ?>" required><br><br>
            
            <label>Amenities (comma separated):</label><br>
            <textarea name="amenities" rows="3"><?php echo htmlspecialchars($room['amenities']); ?></textarea><br><br>
            
            <label>Description:</label><br>
            <textarea name="description" rows="5"><?php echo htmlspecialchars($room['description']); ?></textarea><br><br>
            
            <label>Availability:</label><br>
            <select name="availability">
                <option value="available" <?php if($room['availability']=='available') echo 'selected'; ?>>Available</option>
                <option value="booked" <?php if($room['availability']=='booked') echo 'selected'; ?>>Booked</option>
            </select><br><br>
            
            <button type="submit">Update Room</button>
        </form>
        <p><a href="view_rooms.php">Back to Rooms List</a> | <a href="dashboard.php">Dashboard</a></p>
    </div>
</body>
</html><?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$manager_id = $_SESSION['user_id'];
$message = '';
$error = '';

if (!isset($_GET['id'])) {
    header('Location: view_rooms.php');
    exit();
}

$room_id = intval($_GET['id']);

// Verify ownership
$stmt = $pdo->prepare("SELECT r.*, h.name AS hotel_name 
                       FROM rooms r 
                       JOIN hotels h ON r.hotel_id = h.id 
                       WHERE r.id = ? AND h.manager_id = ?");
$stmt->execute([$room_id, $manager_id]);
$room = $stmt->fetch();

if (!$room) {
    header('Location: view_rooms.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_type = trim($_POST['room_type']);
    $price = floatval($_POST['price']);
    $amenities = trim($_POST['amenities']);
    $description = trim($_POST['description']);
    $availability = $_POST['availability'];

    if (empty($room_type) || $price <= 0) {
        $error = "Room type and price are required.";
    } else {
        $stmt = $pdo->prepare("UPDATE rooms SET room_type=?, price=?, amenities=?, description=?, availability=? WHERE id=?");
        $stmt->execute([$room_type, $price, $amenities, $description, $availability, $room_id]);
        $message = "<div class='success'>Room updated successfully!</div>";

        // Refresh room data
        $room['room_type'] = $room_type;
        $room['price'] = $price;
        $room['amenities'] = $amenities;
        $room['description'] = $description;
        $room['availability'] = $availability;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Room - Hotel Management System</title>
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
            max-width: 700px;
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2.4em;
        }
        .hotel-name {
            text-align: center;
            color: #3498db;
            font-size: 1.3em;
            margin-bottom: 40px;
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
        textarea,
        select {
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
        .success {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }
        .back-link {
            text-align: center;
            margin-top: 40px;
        }
        .back-link a {
            color: #3498db;
            font-size: 1.1em;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Room</h2>
        <p class="hotel-name">Hotel: <strong><?php echo htmlspecialchars($room['hotel_name']); ?></strong></p>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Room Type *</label>
                <input type="text" name="room_type" value="<?php echo htmlspecialchars($room['room_type']); ?>" required>
            </div>

            <div class="form-group">
                <label>Price per Night (USD) *</label>
                <input type="number" name="price" step="0.01" value="<?php echo $room['price']; ?>" required>
            </div>

            <div class="form-group">
                <label>Amenities (comma separated)</label>
                <textarea name="amenities"><?php echo htmlspecialchars($room['amenities']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description"><?php echo htmlspecialchars($room['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Availability</label>
                <select name="availability">
                    <option value="available" <?php echo $room['availability'] === 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="booked" <?php echo $room['availability'] === 'booked' ? 'selected' : ''; ?>>Booked</option>
                </select>
            </div>

            <button type="submit">Update Room</button>
        </form>

        <div class="back-link">
            <a href="view_rooms.php">← Back to My Rooms</a>
        </div>
    </div>
</body>
</html>