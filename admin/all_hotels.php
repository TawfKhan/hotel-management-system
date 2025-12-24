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
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price_per_night = floatval($_POST['price_per_night']);
    $map_location = trim($_POST['map_location']);
    $manager_id = intval($_POST['manager_id']);
    $status = $_POST['status'];

    // Upload directory for hotel images
    $upload_dir = '../uploads/hotels/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $images = [];

    // Handle multiple image uploads
    if (isset($_FILES['hotel_images']) && !empty($_FILES['hotel_images']['name'][0])) {
        foreach ($_FILES['hotel_images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['hotel_images']['error'][$key] == 0) {
                $ext = strtolower(pathinfo($_FILES['hotel_images']['name'][$key], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $file_name = time() . '_hotel_' . uniqid() . '.' . $ext;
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
            INSERT INTO hotels (name, description, price_per_night, map_location, manager_id, status) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert_stmt->execute([$name, $description, $price_per_night, $map_location, $manager_id, $status]);
        $hotel_id = $pdo->lastInsertId();

        // Create hotel image folder and move images
        $hotel_dir = $upload_dir . $hotel_id . '/';
        if (!is_dir($hotel_dir)) mkdir($hotel_dir, 0777, true);
        foreach ($images as $img) {
            rename($img, $hotel_dir . basename($img));
        }

        $message = "Hotel created successfully.";
    } elseif ($action === 'update' && isset($_POST['hotel_id'])) {
        $hotel_id = intval($_POST['hotel_id']);

        $update_stmt = $pdo->prepare("
            UPDATE hotels 
            SET name = ?, description = ?, price_per_night = ?, map_location = ?, manager_id = ?, status = ?
            WHERE id = ?
        ");
        $update_stmt->execute([$name, $description, $price_per_night, $map_location, $manager_id, $status, $hotel_id]);

        // Add new images
        $hotel_dir = $upload_dir . $hotel_id . '/';
        if (!is_dir($hotel_dir)) mkdir($hotel_dir, 0777, true);
        foreach ($images as $img) {
            rename($img, $hotel_dir . basename($img));
        }

        $message = "Hotel updated successfully.";
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);

    // Delete hotel folder and contents
    $hotel_dir = '../uploads/hotels/' . $delete_id . '/';
    if (is_dir($hotel_dir)) {
        array_map('unlink', glob($hotel_dir . '*'));
        rmdir($hotel_dir);
    }

    $delete_stmt = $pdo->prepare("DELETE FROM hotels WHERE id = ?");
    $delete_stmt->execute([$delete_id]);
    $message = "Hotel deleted successfully.";
}

// Fetch all hotels with manager info
$stmt = $pdo->prepare("
    SELECT h.*, u.username AS manager_username, u.name AS manager_name
    FROM hotels h
    LEFT JOIN users u ON h.manager_id = u.id
    ORDER BY h.status DESC, h.name
");
$stmt->execute();
$hotels = $stmt->fetchAll();

// Fetch all approved managers for dropdown
$manager_stmt = $pdo->prepare("SELECT id, username, name FROM users WHERE role = 'manager' AND status = 'approved' ORDER BY username");
$manager_stmt->execute();
$managers = $manager_stmt->fetchAll();

// Get hotel for edit if requested
$edit_hotel = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
    $edit_stmt->execute([$edit_id]);
    $edit_hotel = $edit_stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Hotels Management - Admin Panel</title>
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
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        .hotel-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .hotel-card:hover {
            transform: translateY(-8px);
        }
        .hotel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        .hotel-header h3 {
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
        .status-approved { background: #27ae60; }
        .status-pending { background: #f39c12; }
        .hotel-info {
            margin-bottom: 20px;
        }
        .hotel-info p {
            margin: 10px 0;
            color: #34495e;
        }
        .hotel-info strong {
            color: #2c3e50;
        }
        .hotel-images {
            display: flex;
            overflow-x: auto;
            gap: 15px;
            margin: 20px 0;
            padding: 10px 0;
        }
        .hotel-images img {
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
        .no-hotels {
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
            <h1>All Hotels Management</h1>
            <p class="subtitle">Full CRUD operations for all hotels in the system</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Create/Update Form -->
        <div class="form-container">
            <h2><?php echo $edit_hotel ? 'Edit Hotel' : 'Add New Hotel'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $edit_hotel ? 'update' : 'create'; ?>">
                <?php if ($edit_hotel): ?>
                    <input type="hidden" name="hotel_id" value="<?php echo $edit_hotel['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Hotel Name *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($edit_hotel['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"><?php echo htmlspecialchars($edit_hotel['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Price per Night ($)*</label>
                    <input type="number" name="price_per_night" step="0.01" value="<?php echo $edit_hotel['price_per_night'] ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Google Maps Embed Link (optional)</label>
                    <input type="text" name="map_location" value="<?php echo htmlspecialchars($edit_hotel['map_location'] ?? ''); ?>" placeholder="e.g., https://www.google.com/maps/embed?...">
                </div>
                <div class="form-group">
                    <label>Assigned Manager *</label>
                    <select name="manager_id" required>
                        <option value="">-- Select Manager --</option>
                        <?php foreach ($managers as $manager): ?>
                            <option value="<?php echo $manager['id']; ?>" <?php echo ($edit_hotel && $edit_hotel['manager_id'] == $manager['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($manager['username'] . ' (' . ($manager['name'] ?: 'No name') . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" required>
                        <option value="pending" <?php echo ($edit_hotel && $edit_hotel['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo ($edit_hotel && $edit_hotel['status'] === 'approved') ? 'selected' : ''; ?>>Approved</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Hotel Images (Multiple - JPG/PNG/GIF)</label>
                    <input type="file" name="hotel_images[]" accept="image/*" multiple>
                    <?php if ($edit_hotel): ?>
                        <p><strong>Current Images:</strong></p>
                        <?php 
                        $hotel_dir = '../uploads/hotels/' . $edit_hotel['id'] . '/';
                        $existing_images = glob($hotel_dir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                        if (!empty($existing_images)): 
                            foreach ($existing_images as $img): ?>
                                <img src="<?php echo htmlspecialchars($img); ?>" style="width:150px; height:100px; object-fit:cover; margin:5px; border-radius:8px;">
                            <?php endforeach;
                        else: ?>
                            <p>No images uploaded yet.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <button type="submit" class="submit-btn"><?php echo $edit_hotel ? 'Update Hotel' : 'Create Hotel'; ?></button>
            </form>
        </div>

        <!-- Hotel Grid -->
        <?php if (empty($hotels)): ?>
            <div class="no-hotels">
                <p>No hotels found in the system.</p>
                <p>Add a new hotel above.</p>
            </div>
        <?php else: ?>
            <div class="hotel-grid">
                <?php foreach ($hotels as $hotel): ?>
                    <div class="hotel-card">
                        <div class="hotel-header">
                            <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>
                            <span class="status-badge status-<?php echo $hotel['status']; ?>">
                                <?php echo ucfirst($hotel['status']); ?>
                            </span>
                        </div>

                        <div class="hotel-info">
                            <p><strong>Manager:</strong> <?php echo htmlspecialchars($hotel['manager_username'] . ' (' . ($hotel['manager_name'] ?: '—') . ')'); ?></p>
                            <p><strong>Price/Night:</strong> $<?php echo number_format($hotel['price_per_night'], 2); ?></p>
                            <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($hotel['description'] ?: '—')); ?></p>
                            <?php if ($hotel['map_location']): ?>
                                <p><strong>Map:</strong> <a href="<?php echo htmlspecialchars($hotel['map_location']); ?>" target="_blank">View on Google Maps</a></p>
                            <?php endif; ?>
                        </div>

                        <strong>Hotel Images:</strong>
                        <div class="hotel-images">
                            <?php 
                            $hotel_dir = '../uploads/hotels/' . $hotel['id'] . '/';
                            $images = glob($hotel_dir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                            if (!empty($images)): 
                                foreach ($images as $img): ?>
                                    <img src="<?php echo htmlspecialchars($img); ?>" alt="Hotel Image">
                                <?php endforeach; 
                            else: ?>
                                <div class="no-images">No images uploaded</div>
                            <?php endif; ?>
                        </div>

                        <div class="actions">
                            <a href="?edit=<?php echo $hotel['id']; ?>" class="action-btn">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this hotel and all its images?');">
                                <input type="hidden" name="delete_id" value="<?php echo $hotel['id']; ?>">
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