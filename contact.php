<?php
require 'db_connect.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($body)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Step 1: Create or reuse a guest user automatically
        $guest_username = 'guest_' . substr(md5($email . time()), 0, 10);
        $guest_name = $name;
        $guest_email = $email;
        $dummy_password = password_hash('temporary_guest_password_' . time(), PASSWORD_DEFAULT);

        try {
            // Check if this email already has a guest account
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'guest'");
            $check_stmt->execute([$email]);
            $guest = $check_stmt->fetch();

            if (!$guest) {
                // Create new guest user
                $insert_user = $pdo->prepare("
                    INSERT INTO users (username, name, email, password, role, status, created_at) 
                    VALUES (?, ?, ?, ?, 'guest', 'approved', NOW())
                ");
                $insert_user->execute([$guest_username, $guest_name, $guest_email, $dummy_password]);
                $guest_id = $pdo->lastInsertId();
            } else {
                $guest_id = $guest['id'];
            }

            // Step 2: Send message to admin (change ID if your admin is not 1)
            $admin_id = 1;

            $full_message = "Contact Form Message\n\n";
            $full_message .= "From: $name\n";
            $full_message .= "Email: $email\n";
            $full_message .= "Subject: $subject\n\n";
            $full_message .= "Message:\n$body";

            $msg_stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, message, sent_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $msg_stmt->execute([$guest_id, $admin_id, $full_message]);

            $message = "Thank you, $name! Your message has been sent successfully. We'll get back to you at $email soon.";
            $_POST = []; // Clear form

        } catch (PDOException $e) {
            $error = "Sorry, there was a problem sending your message. Please try again later.";
            error_log("Contact form error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #fff;
        }
        header {
            text-align: center;
            padding: 120px 20px 80px;
            position: relative;
        }
        h1 {
            font-size: 3.8em;
            font-weight: 700;
            margin: 0 0 20px;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.6em;
            opacity: 0.9;
            max-width: 700px;
            margin: 0 auto;
        }
        .auth-buttons {
            position: absolute;
            top: 30px;
            right: 30px;
            display: flex;
            gap: 15px;
        }
        .auth-btn {
            padding: 12px 28px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1em;
            transition: all 0.4s;
            backdrop-filter: blur(10px);
        }
        .login-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid white;
        }
        .login-btn:hover {
            background: white;
            color: #667eea;
        }
        .register-btn {
            background: white;
            color: #667eea;
        }
        .register-btn:hover {
            background: #f0f0f0;
            transform: translateY(-3px);
        }
        .section {
            max-width: 900px;
            margin: -60px auto 80px;
            padding: 0 20px;
            position: relative;
            z-index: 10;
        }
        .contact-card {
            background: white;
            border-radius: 24px;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            color: #333;
        }
        .form-group {
            margin-bottom: 30px;
        }
        label {
            display: block;
            margin-bottom: 12px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.2em;
        }
        input[type="text"],
        input[type="email"],
        textarea {
            width: 100%;
            padding: 18px;
            border: 2px solid #e0e0e0;
            border-radius: 16px;
            font-size: 1.1em;
            background: #f8f9fa;
            transition: all 0.3s;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 4px rgba(102,126,234,0.1);
        }
        textarea {
            height: 220px;
            resize: vertical;
        }
        .submit-btn {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 20px;
            border: none;
            border-radius: 16px;
            font-size: 1.6em;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: all 0.4s;
            box-shadow: 0 10px 30px rgba(39,174,96,0.3);
        }
        .submit-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(39,174,96,0.4);
        }
        .success-message {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            font-size: 1.5em;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            padding: 30px;
            border-radius: 16px;
            text-align: center;
            font-size: 1.4em;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        footer {
            background: rgba(44, 62, 80, 0.95);
            color: white;
            padding: 50px 20px;
            text-align: center;
            margin-top: 100px;
        }
        footer p {
            margin: 10px 0;
            font-size: 1.1em;
        }
        footer a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }
        footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header>
        <div class="auth-buttons">
            <a href="login.php" class="auth-btn login-btn">Login</a>
            <a href="register.php" class="auth-btn register-btn">Register</a>
        </div>
        <h1>Contact Us</h1>
        <p class="subtitle">Have questions? We're here to help you anytime.</p>
    </header>

    <div class="section">
        <div class="contact-card">
            <?php if ($message): ?>
                <div class="success-message"><?php echo nl2br(htmlspecialchars($message)); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="name">Your Name *</label>
                    <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required placeholder="Enter your full name">
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <input type="text" name="subject" id="subject" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>" required placeholder="What's this about?">
                </div>
                <div class="form-group">
                    <label for="body">Your Message *</label>
                    <textarea name="body" id="body" required placeholder="Write your message here..."><?php echo htmlspecialchars($_POST['body'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="submit-btn">Send Message</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> Hotel Management System. All rights reserved.</p>
        <p>
            <a href="home.php">Home</a> | 
            <a href="privacy.php">Privacy Policy</a> | 
            <a href="terms.php">Terms of Service</a>
        </p>
    </footer>
</body>
</html>