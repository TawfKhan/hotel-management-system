<?php
session_start();
require '../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$message = '';
$error = '';

// Handle reply to message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message_id'])) {
    $msg_id = intval($_POST['reply_message_id']);
    $reply_text = trim($_POST['reply_text']);

    if (empty($reply_text)) {
        $error = "Reply message cannot be empty.";
    } else {
        // Get original message details (receiver becomes sender, sender becomes receiver)
        $orig_stmt = $pdo->prepare("SELECT sender_id, receiver_id FROM messages WHERE id = ?");
        $orig_stmt->execute([$msg_id]);
        $orig = $orig_stmt->fetch();

        if ($orig) {
            $insert_stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, message, sent_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $insert_stmt->execute([$orig['receiver_id'], $orig['sender_id'], $reply_text]);
            $message = "Reply sent successfully.";
        } else {
            $error = "Message not found.";
        }
    }
}

// Fetch all messages (grouped by conversation/thread)
$stmt = $pdo->prepare("
    SELECT m.*, 
           sender.username AS sender_username,
           sender.name AS sender_name,
           receiver.username AS receiver_username,
           receiver.name AS receiver_name,
           m.file_path
    FROM messages m
    JOIN users sender ON m.sender_id = sender.id
    JOIN users receiver ON m.receiver_id = receiver.id
    ORDER BY m.sent_at DESC
");
$stmt->execute();
$all_messages = $stmt->fetchAll();

// Group messages into conversations (simple grouping by sender-receiver pair)
$conversations = [];
foreach ($all_messages as $msg) {
    $key = min($msg['sender_id'], $msg['receiver_id']) . '-' . max($msg['sender_id'], $msg['receiver_id']);
    $conversations[$key][] = $msg;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin Panel</title>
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
        .conversation-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(600px, 1fr));
            gap: 30px;
        }
        .conversation-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .conversation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #3498db;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .conversation-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.6em;
        }
        .msg-bubble {
            margin: 15px 0;
            padding: 15px;
            border-radius: 15px;
            max-width: 80%;
            position: relative;
        }
        .msg-sent {
            background: #3498db;
            color: white;
            align-self: flex-end;
            margin-left: auto;
        }
        .msg-received {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .msg-meta {
            font-size: 0.9em;
            opacity: 0.8;
            margin-top: 8px;
        }
        .msg-file {
            margin-top: 10px;
        }
        .msg-file a {
            color: white;
            text-decoration: underline;
        }
        .msg-received .msg-file a {
            color: #3498db;
        }
        .reply-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #ddd;
        }
        .reply-form textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #ddd;
            border-radius: 10px;
            resize: vertical;
            font-size: 16px;
        }
        .reply-form button {
            background: #3498db;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            margin-top: 10px;
            font-weight: bold;
        }
        .reply-form button:hover {
            background: #2980b9;
        }
        .no-messages {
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
            <h1>Messages</h1>
            <p class="subtitle">View and reply to all system messages (including approval documents)</p>
        </header>

        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (empty($conversations)): ?>
            <div class="no-messages">
                <p>No messages in the system yet.</p>
            </div>
        <?php else: ?>
            <div class="conversation-list">
                <?php foreach ($conversations as $conv): ?>
                    <?php 
                    // Determine participants
                    $user1 = $conv[0]['sender_id'] < $conv[0]['receiver_id'] ? $conv[0]['sender_username'] : $conv[0]['receiver_username'];
                    $user2 = $conv[0]['sender_id'] < $conv[0]['receiver_id'] ? $conv[0]['receiver_username'] : $conv[0]['sender_username'];
                    $title = $user1 . ' ↔ ' . $user2;
                    ?>
                    <div class="conversation-card">
                        <div class="conversation-header">
                            <h3><?php echo htmlspecialchars($title); ?></h3>
                        </div>

                        <div class="messages">
                            <?php foreach ($conv as $msg): ?>
                                <div class="msg-bubble <?php echo $msg['sender_id'] == $_SESSION['user_id'] ? 'msg-sent' : 'msg-received'; ?>">
                                    <strong><?php echo htmlspecialchars($msg['sender_id'] == $_SESSION['user_id'] ? 'You' : ($msg['sender_name'] ?: $msg['sender_username'])); ?></strong>
                                    <div class="msg-meta"><?php echo date('M j, Y g:i A', strtotime($msg['sent_at'])); ?></div>
                                    <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                    <?php if ($msg['file_path']): ?>
                                        <div class="msg-file">
                                            <a href="../<?php echo htmlspecialchars($msg['file_path']); ?>" target="_blank">📎 View Attached File</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="reply-form">
                            <form method="POST">
                                <input type="hidden" name="reply_message_id" value="<?php echo $conv[0]['id']; ?>">
                                <textarea name="reply_text" rows="3" placeholder="Type your reply..." required></textarea>
                                <button type="submit">Send Reply</button>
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