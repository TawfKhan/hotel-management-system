<?php
require 'db_connect.php';
session_start();

$roles = ['customer', 'manager'];

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    if (!in_array($role, $roles)) {
        $error = "Invalid role selected.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Server-side validations
        if (empty($username) || empty($email) || empty($password)) {
            $error = "All required fields must be filled.";
        } elseif (strlen($username) < 4) {
            $error = "Username must be at least 4 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } elseif (!preg_match('/^(?=.*[A-Z].*[A-Z].*[A-Z])(?=.*[a-z].*[a-z].*[a-z])(?=.*\d.*\d).{8,}$/', $password)) {
            $error = "Password must be at least 8 characters with 3 uppercase, 3 lowercase, and 2 numbers.";
        } else {
            // Check if username exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username already taken.";
            } else {
                // Handle file uploads
                $upload_dir = 'uploads/users/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $id_image = $payment_card = $document_pdf = null;

                $files = ['id_image' => 'ID/Passport Image', 'payment_card' => 'Payment Card Image'];
                if ($role === 'manager') $files['document_pdf'] = 'Business Document (PDF)';

                foreach ($files as $field => $label) {
                    if (isset($_FILES[$field]) && $_FILES[$field]['error'] == 0) {
                        $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                        $allowed = ($field === 'document_pdf') ? ['pdf'] : ['jpg', 'jpeg', 'png', 'gif'];
                        if (!in_array($ext, $allowed)) {
                            $error = "$label: Only " . implode(', ', $allowed) . " files allowed.";
                            break;
                        }
                        if ($_FILES[$field]['size'] > 5000000) { // 5MB limit
                            $error = "$label: File too large (max 5MB).";
                            break;
                        }
                        $new_name = time() . '_' . $field . '_' . uniqid() . '.' . $ext;
                        $target = $upload_dir . $new_name;
                        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
                            ${$field} = $target;
                        } else {
                            $error = "Failed to upload $label.";
                            break;
                        }
                    } else {
                        $error = "$label is required.";
                        break;
                    }
                }

                if (empty($error)) {
                    $otp = rand(100000, 999999);
                    $_SESSION['otp'] = $otp;
                    $_SESSION['otp_expiry'] = time() + 600; // 10 minutes
                    $_SESSION['otp_data'] = [
                        $username, $email, $password,  // ← Plain text password stored
                        $role, $id_image, $payment_card, $document_pdf
                    ];

                    // Prepare email
                    $subject = "Your Registration OTP - Hotel Management System";
                    $body = "
                    <h2>Welcome to Hotel Management System</h2>
                    <p>Your One-Time Password (OTP) for registration is:</p>
                    <h1 style='color:#3498db; letter-spacing:5px;'>$otp</h1>
                    <p>This code is valid for 10 minutes.</p>
                    <p>If you didn't request this, ignore this email.</p>
                    ";

                    $headers = "MIME-Version: 1.0\r\n";
                    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                    $headers .= "From: no-reply@hotelmanagement.local\r\n";

                    // Try to send email
                    if (mail($email, $subject, $body, $headers)) {
                        $message = "<div class='message success'>
                            OTP sent successfully to <strong>$email</strong>!<br>
                            Check your inbox or spam folder.
                        </div>";
                        echo "<meta http-equiv='refresh' content='3;url=verify_otp.php'>";
                    } else {
                        // Local fallback: Show OTP directly
                        $message = "<div style='background:#fff3cd; padding:20px; border-radius:10px; margin:20px 0; border:1px solid #ffeaa7; text-align:center;'>
                            <strong>📧 Email sending failed (normal on localhost)</strong><br><br>
                            <p>Your registration is saved. For testing, here is your OTP:</p>
                            <h2 style='color:#d39e00; letter-spacing:8px; font-size:2.5em;'>$otp</h2>
                            <p><strong>Valid for 10 minutes</strong></p>
                            <p><a href='verify_otp.php' style='background:#3498db;color:white;padding:12px 25px;text-decoration:none;border-radius:8px;display:inline-block;margin-top:15px;'>Go to OTP Verification →</a></p>
                        </div>";
                    }
                }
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
    <title>Register - Hotel Management System</title>
    <link rel="stylesheet" href="css/style.css">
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
        .register-container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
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
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        .password-info {
            font-size: 0.9em;
            color: #7f8c8d;
            margin-top: 5px;
        }
        .manager-only {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border: 1px dashed #3498db;
        }
        button {
            background: #3498db;
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }
        button:hover {
            background: #2980b9;
        }
        .message {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
            font-weight: bold;
        }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Create Your Account</h2>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Account Type *</label>
                <select name="role" id="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="customer">Customer / Tourist</option>
                    <option value="manager">Hotel Manager</option>
                </select>
            </div>

            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" required placeholder="Choose a unique username">
            </div>

            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="your@email.com">
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" id="password" required placeholder="Min 8 chars">
                <div class="password-info">
                    Must contain: 3 uppercase, 3 lowercase, 2 numbers
                </div>
            </div>

            <div class="form-group">
                <label>ID / Passport Image *</label>
                <input type="file" name="id_image" accept="image/*" required>
            </div>

            <div class="form-group">
                <label>Payment Card Image *</label>
                <input type="file" name="payment_card" accept="image/*" required>
            </div>

            <div class="form-group manager-only" id="manager_fields" style="display:none;">
                <label>Business Registration Document (PDF) *</label>
                <input type="file" name="document_pdf" accept=".pdf">
                <p><small>Required for hotel managers only</small></p>
            </div>

            <button type="submit">Submit Registration</button>
        </form>

        <p style="text-align:center; margin-top:30px;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>

    <script>
        document.getElementById('role').addEventListener('change', function() {
            document.getElementById('manager_fields').style.display = 
                this.value === 'manager' ? 'block' : 'none';
        });

        // Live password strength check
        document.getElementById('password').addEventListener('input', function() {
            const pwd = this.value;
            const infoDiv = this.parentNode.querySelector('.password-info');
            let next = infoDiv.nextElementSibling;
            if (next && next.tagName === 'DIV') next.remove();

            const strength = document.createElement('div');
            strength.style.marginTop = '5px';
            strength.style.fontSize = '0.9em';

            if (pwd.length >= 8 && /[A-Z].*[A-Z].*[A-Z]/.test(pwd) && 
                /[a-z].*[a-z].*[a-z]/.test(pwd) && /\d.*\d/.test(pwd)) {
                strength.style.color = 'green';
                strength.textContent = '✅ Strong password';
            } else if (pwd.length > 0) {
                strength.style.color = 'orange';
                strength.textContent = '⚠ Needs: 3 uppercase, 3 lowercase, 2 numbers, min 8 chars';
            }
            this.parentNode.appendChild(strength);
        });
    </script>
</body>
</html>