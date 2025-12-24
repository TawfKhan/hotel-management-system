<?php
session_start();
require 'db_connect.php';  // $pdo available

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp'] ?? '');

    if (empty($entered_otp)) {
        $error = "Please enter the OTP code.";
    } 
    elseif (!isset($_SESSION['otp']) || !isset($_SESSION['otp_expiry']) || !isset($_SESSION['otp_data'])) {
        $error = "Session expired or invalid. Please register again.";
    } 
    elseif (time() > $_SESSION['otp_expiry']) {
        $error = "OTP has expired. Please register again.";
        unset($_SESSION['otp'], $_SESSION['otp_expiry'], $_SESSION['otp_data']);
    } 
    elseif ($entered_otp === (string)$_SESSION['otp']) {
        // Extract data — password is plain text (from register.php)
        [$username, $email, $password, $role, $id_image, $payment_card, $document_pdf] = $_SESSION['otp_data'];

        $stmt = $pdo->prepare("
            INSERT INTO users 
            (username, email, password, role, id_image, payment_card_image, document_pdf, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([$username, $email, $password, $role, $id_image, $payment_card, $document_pdf]);

        unset($_SESSION['otp'], $_SESSION['otp_expiry'], $_SESSION['otp_data']);

        $message = "
            <div style='background:#d4edda; color:#155724; padding:30px; border-radius:12px; text-align:center; border:1px solid #c3e6cb;'>
                <h3 style='color:#155724;'>✅ Registration Successful!</h3>
                <p>Your account has been created and is now <strong>pending admin approval</strong>.</p>
                <p>You will be able to log in once an administrator approves your registration.</p>
                <br>
                <a href='login.php' style='background:#28a745; color:white; padding:16px 35px; text-decoration:none; border-radius:10px; font-size:18px; font-weight:bold;'>Go to Login Page</a>
            </div>
        ";
    } 
    else {
        $error = "Invalid OTP. Please check and try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Hotel Management System</title>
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
        .otp-container {
            background: white;
            padding: 50px;
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 500px;
            text-align: center;
        }
        h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 2.4em;
        }
        .info {
            color: #7f8c8d;
            margin-bottom: 30px;
            font-size: 1.1em;
        }
        input[type="text"] {
            width: 100%;
            padding: 18px;
            font-size: 32px;
            text-align: center;
            letter-spacing: 15px;
            border: 2px solid #ddd;
            border-radius: 12px;
            margin: 20px 0;
            background: #f8f9fa;
            box-sizing: border-box;
        }
        input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 4px rgba(52,152,219,0.2);
        }
        button {
            background: #3498db;
            color: white;
            padding: 16px;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        button:hover {
            background: #2980b9;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 18px;
            border-radius: 10px;
            margin: 20px 0;
            border: 1px solid #f5c6cb;
            font-size: 1.1em;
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
    <div class="otp-container">
        <h2>Verify Your Email</h2>
        <p class="info">Enter the 6-digit OTP displayed after registration</p>

        <?php if ($message): ?>
            <?php echo $message; ?>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST">
                <input 
                    type="text" 
                    name="otp" 
                    maxlength="6" 
                    required 
                    placeholder="------" 
                    autocomplete="off"
                    pattern="[0-9]{6}"
                    title="Enter 6 digits only"
                >
                <br>
                <button type="submit">Verify OTP</button>
            </form>
        <?php endif; ?>

        <a href="register.php" class="back-link">← Back to Registration</a>
    </div>
</body>
</html>