<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Check current admin count
$admin_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'approved'")->fetchColumn();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin_count < 3) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $name = trim($_POST['name'] ?? '');

    // Validations
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Username, email, and password are required.";
    } elseif (strlen($username) < 4) {
        $error = "Username must be at least 4 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!preg_match('/^(?=.*[A-Z].*[A-Z].*[A-Z])(?=.*[a-z].*[a-z].*[a-z])(?=.*\d.*\d).{8,}$/', $password)) {
        $error = "Password must be at least 8 characters with 3 uppercase, 3 lowercase, and 2 numbers.";
    } else {
        // Check username uniqueness
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Username already taken.";
        } else {
            // Plain text password (for local testing only)
            $plain_password = $password;

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, name, status) VALUES (?, ?, ?, 'admin', ?, 'approved')");
            try {
                $stmt->execute([$username, $email, $plain_password, $name]);
                $message = "New admin registered successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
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
    <title>Register New Admin - Hotel Management System</title>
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
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }
        h2 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2.4em;
        }
        .subtitle {
            color: #7f8c8d;
            margin-bottom: 40px;
            font-size: 1.2em;
        }
        .admin-count {
            font-size: 1.1em;
            color: #3498db;
            margin-bottom: 30px;
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #34495e;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            box-sizing: border-box;
            transition: border 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        .password-info {
            font-size: 0.9em;
            color: #7f8c8d;
            margin-top: 8px;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
        }
        button {
            background: #9b59b6;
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
            background: #8e44ad;
        }
        .message, .error {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: bold;
        }
        .message {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .max-admins {
            background: #fdf2f2;
            color: #c0392b;
            padding: 20px;
            border-radius: 12px;
            border: 2px dashed #e74c3c;
            font-size: 1.2em;
        }
        .back-link {
            margin-top: 30px;
            display: block;
            color: #3498db;
            font-size: 1.1em;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Register New Administrator</h2>
        <p class="subtitle">Add a new admin to the system (Maximum 3 allowed)</p>
        <div class="admin-count">Current Admins: <?php echo $admin_count; ?> / 3</div>

        <?php if ($admin_count >= 3): ?>
            <div class="max-admins">
                <strong>Maximum number of administrators reached.</strong><br>
                You cannot register more admins at this time.
            </div>
        <?php else: ?>
            <?php if ($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" name="username" id="username" required placeholder="Choose a unique username">
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" required placeholder="admin@example.com">
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" name="password" id="password" required placeholder="Strong password required">
                    <div class="password-info">
                        <strong>Requirements:</strong><br>
                        • At least 8 characters<br>
                        • 3 uppercase letters (A-Z)<br>
                        • 3 lowercase letters (a-z)<br>
                        • 2 numbers (0-9)
                    </div>
                </div>

                <div class="form-group">
                    <label for="name">Full Name (Optional)</label>
                    <input type="text" name="name" id="name" placeholder="Administrator's full name">
                </div>

                <button type="submit">Register New Admin</button>
            </form>
        <?php endif; ?>

        <a href="dashboard.php" class="back-link">← Back to Admin Dashboard</a>
    </div>
</body>
</html>