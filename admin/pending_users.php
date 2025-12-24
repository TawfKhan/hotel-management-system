<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Handle approve/decline/suspend actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action']; // approved, declined, suspended

    $allowed = ['approved', 'declined', 'suspended'];
    if (in_array($action, $allowed)) {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$action, $user_id]);
        $message = "User status updated to '$action' successfully.";
    } else {
        $error = "Invalid action.";
    }
}

// Fetch pending users
$stmt = $pdo->prepare("SELECT * FROM users WHERE status = 'pending' ORDER BY id DESC");
$stmt->execute();
$pending_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending User Approvals - Admin Panel</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        th {
            background: #3498db;
            color: white;
            padding: 18px;
            text-align: left;
            font-size: 1.1em;
        }
        td {
            padding: 18px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .doc-links a {
            display: block;
            margin: 8px 0;
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }
        .doc-links a:hover {
            text-decoration: underline;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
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
        .btn-suspend {
            background: #f39c12;
            color: white;
        }
        .btn-suspend:hover { background: #e67e22; }
        .no-data {
            text-align: center;
            padding: 60px;
            color: #95a5a6;
            font-size: 1.4em;
        }
        .back-link {
            text-align: center;
            margin-top: 50px;
        }
        .back-link a {
            background: #3498db;
            color: white;
            padding: 14px 35px;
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
            <h1>Pending User Approvals</h1>
            <p class="subtitle">Review and approve/decline new registrations</p>
        </header>

        <?php if (isset($message)): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($pending_users)): ?>
            <div class="no-data">
                <p>No pending user registrations at the moment.</p>
                <p>All new users have been processed.</p>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Documents</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_users as $user): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['name'] ?: '—'); ?></td>
                        <td><?php echo ucfirst($user['role']); ?></td>
                        <td class="doc-links">
                            <?php if ($user['id_image']): ?>
                                <a href="../<?php echo htmlspecialchars($user['id_image']); ?>" target="_blank">📄 ID / Passport</a>
                            <?php endif; ?>
                            <?php if ($user['payment_card_image']): ?>
                                <a href="../<?php echo htmlspecialchars($user['payment_card_image']); ?>" target="_blank">💳 Payment Card</a>
                            <?php endif; ?>
                            <?php if ($user['document_pdf'] && $user['role'] === 'manager'): ?>
                                <a href="../<?php echo htmlspecialchars($user['document_pdf']); ?>" target="_blank">📑 Business Document (PDF)</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="approved" class="btn btn-approve" onclick="return confirm('Approve this user?')">Approve</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="declined" class="btn btn-decline" onclick="return confirm('Decline this user?')">Decline</button>
                                </form>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="action" value="suspended" class="btn btn-suspend" onclick="return confirm('Suspend this user?')">Suspend</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="back-link">
            <a href="dashboard.php">← Back to Admin Dashboard</a>
        </div>
    </div>
</body>
</html>