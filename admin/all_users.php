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
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'] ?? null;

    // Upload directories
    $upload_dir = '../uploads/users/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $id_image = null;
    $payment_card_image = null;
    $document_pdf = null;

    // Handle file uploads
    if (isset($_FILES['id_image']) && $_FILES['id_image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['id_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $id_image = $upload_dir . time() . '_id_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['id_image']['tmp_name'], $id_image);
        }
    }

    if (isset($_FILES['payment_card_image']) && $_FILES['payment_card_image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['payment_card_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $payment_card_image = $upload_dir . time() . '_card_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['payment_card_image']['tmp_name'], $payment_card_image);
        }
    }

    if ($role === 'manager' && isset($_FILES['document_pdf']) && $_FILES['document_pdf']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['document_pdf']['name'], PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $document_pdf = $upload_dir . time() . '_doc_' . uniqid() . '.pdf';
            move_uploaded_file($_FILES['document_pdf']['tmp_name'], $document_pdf);
        }
    }

    if ($action === 'create') {
        if (empty($password)) {
            $error = "Password required for new user.";
        } else {
            $insert_stmt = $pdo->prepare("
                INSERT INTO users 
                (username, email, name, role, password, status, id_image, payment_card_image, document_pdf) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert_stmt->execute([
                $username, $email, $name, $role, $password, $status,
                $id_image, $payment_card_image, $document_pdf
            ]);
            $message = "User created successfully.";
        }
    } elseif ($action === 'update' && isset($_POST['user_id'])) {
        $user_id = intval($_POST['user_id']);

        $update_fields = [];
        $update_params = [];

        $update_fields[] = "username = ?";
        $update_params[] = $username;
        $update_fields[] = "email = ?";
        $update_params[] = $email;
        $update_fields[] = "name = ?";
        $update_params[] = $name;
        $update_fields[] = "role = ?";
        $update_params[] = $role;
        $update_fields[] = "status = ?";
        $update_params[] = $status;

        if ($id_image) {
            $update_fields[] = "id_image = ?";
            $update_params[] = $id_image;
        }
        if ($payment_card_image) {
            $update_fields[] = "payment_card_image = ?";
            $update_params[] = $payment_card_image;
        }
        if ($document_pdf) {
            $update_fields[] = "document_pdf = ?";
            $update_params[] = $document_pdf;
        }
        if (!empty($password)) {
            $update_fields[] = "password = ?";
            $update_params[] = $password;
        }

        $update_params[] = $user_id;

        $update_sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute($update_params);

        $message = "User updated successfully.";
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $delete_stmt->execute([$delete_id]);
    $message = "User deleted successfully.";
}

// Fetch all non-admin users
$stmt = $pdo->prepare("
    SELECT id, username, email, name, role, status, 
           id_image, payment_card_image, document_pdf
    FROM users 
    WHERE role IN ('customer', 'manager')
    ORDER BY role DESC, username
");
$stmt->execute();
$users = $stmt->fetchAll();

// Get user for edit if requested
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role IN ('customer', 'manager')");
    $edit_stmt->execute([$edit_id]);
    $edit_user = $edit_stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Users Management - Admin Panel</title>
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
        .form-group input, .form-group select {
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
        .user-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        .user-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .user-card:hover {
            transform: translateY(-8px);
        }
        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        .user-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.8em;
        }
        .role-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            color: white;
        }
        .role-manager { background: #9b59b6; }
        .role-customer { background: #3498db; }
        .user-info {
            margin-bottom: 20px;
        }
        .user-info p {
            margin: 10px 0;
            color: #34495e;
        }
        .user-info strong {
            color: #2c3e50;
        }
        .doc-links {
            margin-top: 20px;
        }
        .doc-links a {
            display: block;
            margin: 10px 0;
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }
        .doc-links a:hover {
            text-decoration: underline;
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
        .no-users {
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
            <h1>All Users Management</h1>
            <p class="subtitle">Full CRUD operations for customers and managers with document upload</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Create/Update Form -->
        <div class="form-container">
            <h2><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="<?php echo $edit_user ? 'update' : 'create'; ?>">
                <?php if ($edit_user): ?>
                    <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($edit_user['username'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($edit_user['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" required>
                        <option value="customer" <?php echo ($edit_user['role'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                        <option value="manager" <?php echo ($edit_user['role'] ?? '') === 'manager' ? 'selected' : ''; ?>>Manager</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" required>
                        <option value="pending" <?php echo ($edit_user['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo ($edit_user['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password <?php echo $edit_user ? '(Leave blank to keep current)' : '*'; ?></label>
                    <input type="password" name="password" <?php echo $edit_user ? '' : 'required'; ?>>
                </div>
                <div class="form-group">
                    <label>ID / Passport Image (JPG/PNG)</label>
                    <input type="file" name="id_image" accept="image/*">
                    <?php if ($edit_user && $edit_user['id_image']): ?>
                        <p>Current: <a href="../<?php echo htmlspecialchars($edit_user['id_image']); ?>" target="_blank">View</a></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Payment Card Image (JPG/PNG)</label>
                    <input type="file" name="payment_card_image" accept="image/*">
                    <?php if ($edit_user && $edit_user['payment_card_image']): ?>
                        <p>Current: <a href="../<?php echo htmlspecialchars($edit_user['payment_card_image']); ?>" target="_blank">View</a></p>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>Business Document (PDF) <?php echo ($edit_user && $edit_user['role'] === 'manager') || (!$edit_user && $_POST['role'] ?? '' === 'manager') ? '*' : '(Manager only)'; ?></label>
                    <input type="file" name="document_pdf" accept=".pdf" <?php echo (!$edit_user && ($_POST['role'] ?? '') === 'manager') || ($edit_user && $edit_user['role'] === 'manager') ? 'required' : ''; ?>>
                    <?php if ($edit_user && $edit_user['document_pdf']): ?>
                        <p>Current: <a href="../<?php echo htmlspecialchars($edit_user['document_pdf']); ?>" target="_blank">View</a></p>
                    <?php endif; ?>
                </div>
                <button type="submit" class="submit-btn"><?php echo $edit_user ? 'Update User' : 'Create User'; ?></button>
            </form>
        </div>

        <!-- User Grid -->
        <?php if (empty($users)): ?>
            <div class="no-users">
                <p>No users found.</p>
                <p>Add a new user above.</p>
            </div>
        <?php else: ?>
            <div class="user-grid">
                <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <div class="user-header">
                            <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                            <span class="role-badge role-<?php echo $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </div>

                        <div class="user-info">
                            <p><strong>Full Name:</strong> <?php echo htmlspecialchars($user['name'] ?: '—'); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><strong>Status:</strong> <?php echo ucfirst($user['status']); ?></p>
                        </div>

                        <div class="doc-links">
                            <strong>Submitted Documents:</strong><br>
                            <?php if ($user['id_image']): ?>
                                <a href="../<?php echo htmlspecialchars($user['id_image']); ?>" target="_blank">📄 ID / Passport</a>
                            <?php endif; ?>
                            <?php if ($user['payment_card_image']): ?>
                                <a href="../<?php echo htmlspecialchars($user['payment_card_image']); ?>" target="_blank">💳 Payment Card</a>
                            <?php endif; ?>
                            <?php if ($user['document_pdf'] && $user['role'] === 'manager'): ?>
                                <a href="../<?php echo htmlspecialchars($user['document_pdf']); ?>" target="_blank">📑 Business Document (PDF)</a>
                            <?php endif; ?>
                        </div>

                        <div class="actions">
                            <a href="?edit=<?php echo $user['id']; ?>" class="action-btn">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="delete_id" value="<?php echo $user['id']; ?>">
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