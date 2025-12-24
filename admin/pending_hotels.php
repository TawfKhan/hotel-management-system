<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle approve/decline actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['hotel_id'])) {
    $hotel_id = intval($_POST['hotel_id']);
    $action = $_POST['action']; // approved or declined

    if (in_array($action, ['approved', 'declined'])) {
        $stmt = $pdo->prepare("UPDATE hotels SET status = ? WHERE id = ?");
        $stmt->execute([$action, $hotel_id]);
        $message = "Hotel status updated to '$action' successfully.";
    } else {
        $error = "Invalid action.";
    }
}

// Fetch pending hotels with manager info
$stmt = $pdo->prepare("
    SELECT h.*, u.username AS manager_username, u.email AS manager_email, u.name AS manager_name
    FROM hotels h
    JOIN users u ON h.manager_id = u.id
    WHERE h.status = 'pending'
    ORDER BY h.id DESC
");
$stmt->execute();
$pending_hotels = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Hotel Approvals - Admin Panel</title>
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
        .message, .error {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
            font-weight: bold;
        }
        .message { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(600px, 1fr));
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
        .manager-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 1.1em;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .detail-item strong {
            color: #34495e;
        }
        .bank-accounts {
            background: #f0f8ff;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 1.1em;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-approve {
            background: #27ae60;
            color: white;
        }
        .btn-approve:hover { background: #219a52; }
        .btn-decline {
            background: #e74c3c;
            color: white;
        }
        .btn-decline:hover { background: #c0392b; }
        .no-data {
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
            <h1>Pending Hotel Approvals</h1>
            <p class="subtitle">Review and approve or decline new hotel listings</p>
        </header>

        <?php if (isset($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($pending_hotels)): ?>
            <div class="no-data">
                <p>No pending hotel listings at the moment.</p>
                <p>All submitted hotels have been processed.</p>
            </div>
        <?php else: ?>
            <div class="hotel-grid">
                <?php foreach ($pending_hotels as $hotel): ?>
                    <div class="hotel-card">
                        <div class="hotel-header">
                            <h3><?php echo htmlspecialchars($hotel['name']); ?></h3>
                        </div>

                        <div class="manager-info">
                            <strong>Submitted by:</strong> <?php echo htmlspecialchars($hotel['manager_name'] ?: $hotel['manager_username']); ?><br>
                            <strong>Email:</strong> <?php echo htmlspecialchars($hotel['manager_email']); ?>
                        </div>

                        <div class="details-grid">
                            <div class="detail-item">
                                <strong>Description:</strong><br>
                                <?php echo nl2br(htmlspecialchars($hotel['description'] ?: 'No description provided.')); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Base Price/Night:</strong> $<?php echo number_format($hotel['price_per_night'], 2); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Map Location:</strong><br>
                                <?php if ($hotel['map_location']): ?>
                                    <a href="<?php echo htmlspecialchars($hotel['map_location']); ?>" target="_blank">Open Google Maps</a>
                                <?php else: ?>Not provided<?php endif; ?>
                            </div>
                        </div>

                        <div class="bank-accounts">
                            <strong>Bank Accounts:</strong><br>
                            CBE: <?php echo htmlspecialchars($hotel['cbe_account'] ?: '—'); ?><br>
                            BOA: <?php echo htmlspecialchars($hotel['boa_account'] ?: '—'); ?><br>
                            Awash: <?php echo htmlspecialchars($hotel['awash_account'] ?: '—'); ?><br>
                            Coop: <?php echo htmlspecialchars($hotel['coop_account'] ?: '—'); ?>
                        </div>

                        <div class="btn-group">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="hotel_id" value="<?php echo $hotel['id']; ?>">
                                <button type="submit" name="action" value="approved" class="btn btn-approve" onclick="return confirm('Approve this hotel?')">Approve Hotel</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="hotel_id" value="<?php echo $hotel['id']; ?>">
                                <button type="submit" name="action" value="declined" class="btn btn-decline" onclick="return confirm('Decline this hotel?')">Decline Hotel</button>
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