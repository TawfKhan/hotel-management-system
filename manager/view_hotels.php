<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager' || $_SESSION['status'] !== 'approved') {
    header('Location: ../login.php');
    exit();
}

$manager_id = $_SESSION['user_id'];
$message = '';

// Handle delete
if (isset($_POST['delete_hotel'])) {
    $hotel_id = intval($_POST['delete_hotel']);

    $check = $pdo->prepare("SELECT id FROM hotels WHERE id = ? AND manager_id = ?");
    $check->execute([$hotel_id, $manager_id]);
    if ($check->fetch()) {
        // Delete hotel folder and contents
        $hotel_dir = "../uploads/hotels/$hotel_id";
        if (is_dir($hotel_dir)) {
            array_map('unlink', glob("$hotel_dir/*"));
            rmdir($hotel_dir);
        }

        $pdo->prepare("DELETE FROM hotels WHERE id = ?")->execute([$hotel_id]);
        $message = "<div class='success'>Hotel and all associated data deleted successfully.</div>";
    }
}

// Fetch manager's hotels
$stmt = $pdo->prepare("SELECT * FROM hotels WHERE manager_id = ? ORDER BY id DESC");
$stmt->execute([$manager_id]);
$hotels = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Hotels - Hotel Management System</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            font-size: 2.8em;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: #7f8c8d;
            margin-bottom: 40px;
        }
        .actions {
            text-align: center;
            margin-bottom: 40px;
        }
        .actions a {
            background: #3498db;
            color: white;
            padding: 16px 35px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.2em;
        }
        .actions a:hover {
            background: #2980b9;
        }
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }
        .hotel-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .hotel-card:hover {
            transform: translateY(-10px);
        }
        .hotel-card h3 {
            color: #3498db;
            margin-top: 0;
            font-size: 1.8em;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        .status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9em;
        }
        .status-approved { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-declined { background: #f8d7da; color: #721c24; }
        .btn-group {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-edit {
            background: #f39c12;
            color: white;
        }
        .btn-edit:hover { background: #e67e22; }
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        .btn-delete:hover { background: #c0392b; }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
        }
        .no-hotels {
            text-align: center;
            color: #95a5a6;
            font-size: 1.4em;
            padding: 60px;
        }
        .back-link {
            text-align: center;
            margin-top: 50px;
        }
        .back-link a {
            color: #3498db;
            font-size: 1.2em;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>My Hotels</h1>
        <p class="subtitle">View and manage your listed hotels</p>

        <div class="actions">
            <a href="list_hotel.php">+ List New Hotel</a>
        </div>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>

        <?php if (empty($hotels)): ?>
            <div class="no-hotels">
                <p>You haven't listed any hotels yet.</p>
                <p>Start by listing your first hotel!</p>
            </div>
        <?php else: ?>
            <div class="hotel-grid">
                <?php foreach ($hotels as $hotel): ?>
                    <div class="hotel-card">
                        <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>
                        <p><strong>Price/Night:</strong> $<?php echo number_format($hotel['price_per_night'], 2); ?></p>
                        <p><strong>Status:</strong> 
                            <span class="status status-<?php echo $hotel['status']; ?>">
                                <?php echo ucfirst($hotel['status']); ?>
                            </span>
                        </p>
                        <p><strong>Map:</strong> 
                            <?php if ($hotel['map_location']): ?>
                                <a href="<?php echo htmlspecialchars($hotel['map_location']); ?>" target="_blank">View on Map</a>
                            <?php else: ?>—<?php endif; ?>
                        </p>

                        <div class="btn-group">
                            <a href="edit_hotel.php?id=<?php echo $hotel['id']; ?>" class="btn btn-edit">Edit</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this hotel and all its rooms/images permanently?')">
                                <input type="hidden" name="delete_hotel" value="<?php echo $hotel['id']; ?>">
                                <button type="submit" class="btn btn-delete">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>