<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$customer_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle sending a reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message_id'])) {
    $msg_id = intval($_POST['reply_message_id']);
    $reply_text = trim($_POST['reply_text']);

    if (empty($reply_text)) {
        $error = "Reply cannot be empty.";
    } else {
        // Get original message to determine who to reply to
        $orig_stmt = $pdo->prepare("SELECT sender_id, receiver_id FROM messages WHERE id = ?");
        $orig_stmt->execute([$msg_id]);
        $orig = $orig_stmt->fetch();

        if ($orig && ($orig['sender_id'] == $customer_id || $orig['receiver_id'] == $customer_id)) {
            $new_sender = $customer_id;
            $new_receiver = ($orig['sender_id'] == $customer_id) ? $orig['receiver_id'] : $orig['sender_id'];

            $insert_stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, message, sent_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $insert_stmt->execute([$new_sender, $new_receiver, $reply_text]);
            $message = "Reply sent successfully!";
        } else {
            $error = "Invalid message.";
        }
    }
}

// Fetch all messages involving this customer
$stmt = $pdo->prepare("
    SELECT m.*, 
           s.username AS sender_username, s.name AS sender_name, s.role AS sender_role,
           r.username AS receiver_username, r.name AS receiver_name, r.role AS receiver_role
    FROM messages m
    JOIN users s ON m.sender_id = s.id
    JOIN users r ON m.receiver_id = r.id
    WHERE m.sender_id = ? OR m.receiver_id = ?
    ORDER BY m.sent_at DESC
");
$stmt->execute([$customer_id, $customer_id]);
$all_messages = $stmt->fetchAll();

// Group messages into conversations (by sender-receiver pair)
$conversations = [];
foreach ($all_messages as $msg) {
    $pair = [$msg['sender_id'], $msg['receiver_id']];
    sort($pair);
    $key = implode('-', $pair);
    $conversations[$key][] = $msg;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Messages - Hotel Management System</title>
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
        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 30px;
        }
        header {
            text-align: center;
            margin-bottom: 40px;
        }
        h1 {
            font-size: 3.2em;
            font-weight: 700;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .subtitle {
            font-size: 1.4em;
            opacity: 0.9;
        }
        .alert {
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            font-size: 1.3em;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        .success-alert { background: rgba(39, 174, 96, 0.3); }
        .error-alert { background: rgba(231, 76, 60, 0.3); }
        .conversations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 30px;
        }
        .conversation-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.25);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.4s;
        }
        .conversation-card:hover {
            transform: translateY(-10px);
        }
        .conv-header {
            background: rgba(255,255,255,0.2);
            padding: 20px;
            text-align: center;
            border-bottom: 2px solid rgba(255,255,255,0.3);
        }
        .conv-header h3 {
            margin: 0;
            font-size: 1.7em;
        }
        .messages-container {
            max-height: 450px;
            overflow-y: auto;
            padding: 20px;
        }
        .msg-bubble {
            margin: 15px 0;
            padding: 16px 20px;
            border-radius: 20px;
            max-width: 80%;
            word-wrap: break-word;
        }
        .msg-sent {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 5px;
        }
        .msg-received {
            background: rgba(255,255,255,0.25);
            color: white;
            margin-right: auto;
            border-bottom-left-radius: 5px;
        }
        .sender-name {
            font-weight: 600;
            font-size: 1em;
            margin-bottom: 6px;
        }
        .msg-meta {
            font-size: 0.85em;
            opacity: 0.8;
            margin-top: 8px;
        }
        .msg-file a {
            color: #fff;
            background: rgba(0,0,0,0.2);
            padding: 8px 15px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            font-weight: 600;
        }
        .reply-form {
            padding: 20px;
            background: rgba(255,255,255,0.1);
            border-top: 1px solid rgba(255,255,255,0.2);
        }
        .reply-form textarea {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 16px;
            background: rgba(255,255,255,0.2);
            color: white;
            font-size: 1.1em;
            resize: vertical;
            min-height: 100px;
        }
        .reply-form textarea::placeholder {
            color: rgba(255,255,255,0.7);
        }
        .reply-form button {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.1em;
            margin-top: 15px;
            transition: all 0.3s;
        }
        .reply-form button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(39,174,96,0.4);
        }
        .no-messages {
            text-align: center;
            padding: 100px 20px;
            font-size: 1.8em;
            opacity: 0.8;
        }
        .back-link {
            text-align: center;
            margin: 80px 0 40px;
        }
        .back-link a {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 18px 50px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.4em;
            transition: all 0.4s;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .back-link a:hover {
            background: rgba(255,255,255,0.35);
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>My Messages</h1>
            <p class="subtitle">Stay in touch with hotel managers and support</p>
        </header>

        <?php if ($message): ?>
            <div class="alert success-alert"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error-alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($conversations)): ?>
            <div class="no-messages">
                <p>No messages yet.</p>
                <p>You'll receive notifications here when managers or admin reply to your bookings.</p>
            </div>
        <?php else: ?>
            <div class="conversations-grid">
                <?php foreach ($conversations as $conv): ?>
                    <?php
                    // Determine who the other person is
                    $other_name = ($conv[0]['sender_id'] == $customer_id)
                        ? ($conv[0]['receiver_name'] ?: $conv[0]['receiver_username'])
                        : ($conv[0]['sender_name'] ?: $conv[0]['sender_username']);

                    $other_role = ($conv[0]['sender_id'] == $customer_id)
                        ? ucfirst($conv[0]['receiver_role'])
                        : ucfirst($conv[0]['sender_role']);

                    $title = $other_role . ": " . $other_name;
                    ?>
                    <div class="conversation-card">
                        <div class="conv-header">
                            <h3><?php echo htmlspecialchars($title); ?></h3>
                        </div>

                        <div class="messages-container">
                            <?php foreach ($conv as $msg): ?>
                                <div class="msg-bubble <?php echo $msg['sender_id'] == $customer_id ? 'msg-sent' : 'msg-received'; ?>">
                                    <div class="sender-name">
                                        <?php echo $msg['sender_id'] == $customer_id ? 'You' : htmlspecialchars($msg['sender_name'] ?: $msg['sender_username']); ?>
                                    </div>
                                    <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                    <div class="msg-meta">
                                        <?php echo date('M j, Y \a\t g:i A', strtotime($msg['sent_at'])); ?>
                                    </div>
                                    <?php if ($msg['file_path']): ?>
                                        <div class="msg-file">
                                            <a href="../<?php echo htmlspecialchars($msg['file_path']); ?>" target="_blank">
                                                📎 View Your Payment Proof
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="reply-form">
                            <form method="POST">
                                <input type="hidden" name="reply_message_id" value="<?php echo $conv[0]['id']; ?>">
                                <textarea name="reply_text" rows="4" placeholder="Reply to <?php echo htmlspecialchars($other_name); ?>..." required></textarea>
                                <button type="submit">Send Reply</button>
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