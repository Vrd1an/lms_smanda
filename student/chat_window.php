<?php
// Chat Window - Direct messaging interface
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/NotificationHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$friend_id = isset($_GET['friend_id']) ? (int) $_GET['friend_id'] : 0;

/* ===== VERIFY FRIENDSHIP ===== */
$stmt = $pdo->prepare("
    SELECT 1 FROM friendships 
    WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) 
    AND status = 'accepted'
");
$stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id]);
if (!$stmt->fetch()) {
    $_SESSION['error'] = "Anda hanya bisa chat dengan teman!";
    header('Location: friends.php');
    exit();
}

/* ===== FRIEND INFO ===== */
$stmt = $pdo->prepare("SELECT u.full_name, u.avatar_url FROM users u WHERE u.id = ?");
$stmt->execute([$friend_id]);
$friend = $stmt->fetch();

/* ===== GET ALL MESSAGES ===== */
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as sender_name 
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE (m.sender_id = ? AND m.receiver_id = ?) 
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id]);
$messages = $stmt->fetchAll();

/* ===== MARK AS READ ===== */
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?");
$stmt->execute([$current_user_id, $friend_id]);

/* ===== SEND MESSAGE ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message_text = trim($_POST['message']);
    if (strlen($message_text) > 0) {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$current_user_id, $friend_id, $message_text]);

        // Send email notification
        NotificationHelper::init($pdo);
        NotificationHelper::notifyNewMessage($friend_id, $current_user_id, $message_text);

        header('Location: chat_window.php?friend_id=' . $friend_id);
        exit();
    }
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Chat - <?= htmlspecialchars($friend['full_name']) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            margin: 0;
        }

        .chat-container {
            max-width: 900px;
            margin: 20px auto;
            height: calc(100vh - 140px);
            display: flex;
            flex-direction: column;
        }

        /* ===== HEADER ===== */
        .chat-header {
            background: white;
            border-radius: 20px 20px 0 0;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .back-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #495057;
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #e9ecef;
        }

        /* ===== MESSAGES ===== */
        .chat-messages {
            background: white;
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .message-item {
            display: flex;
            margin-bottom: 16px;
        }

        .message-item.received {
            justify-content: flex-start;
        }

        .message-item.sent {
            justify-content: flex-end;
        }

        /* Wrapper for bubble */
        .message-item>div {
            max-width: 70%;
        }

        /* Bubble - SAME COLOR for both */
        .message-bubble {
            background: #f1f3f5;
            color: #212529;
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 15px;
            line-height: 1.5;
            word-wrap: break-word;
            white-space: normal;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }

        /* Time */
        .message-time {
            font-size: 11px;
            color: #868e96;
            margin-top: 4px;
            padding: 0 4px;
        }

        /* ===== INPUT ===== */
        .chat-input {
            background: white;
            border-radius: 0 0 20px 20px;
            padding: 16px;
            display: flex;
            gap: 12px;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
        }

        .input-box {
            flex: 1;
            border: 2px solid #e9ecef;
            border-radius: 24px;
            padding: 12px 18px;
            font-size: 14px;
            outline: none;
        }

        .input-box:focus {
            border-color: #4e73df;
        }

        .btn-send {
            background: #4e73df;
            color: white;
            border: none;
            padding: 12px 28px;
            border-radius: 24px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-send:hover {
            background: #3b5bdb;
            transform: scale(1.02);
        }

        /* Mobile Responsive - Full Screen */
        @media (max-width: 768px) {
            body {
                background: white;
                margin: 0;
                padding: 0;
            }

            .chat-container {
                max-width: 100%;
                margin: 0;
                height: 100vh;
                border-radius: 0;
            }

            .chat-header {
                border-radius: 0;
            }

            .chat-input {
                border-radius: 0;
            }
        }
    </style>
</head>

<body>

    <div class="chat-container">

        <!-- header -->
        <div class="chat-header">
            <button onclick="history.back()" class="back-btn">
                <i class="fa fa-arrow-left"></i>
                Kembali
            </button>

            <a href="view_profile.php?user_id=<?= $friend_id ?>&return=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
                style="display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; flex: 1;">
                <img src="<?= !empty($friend['avatar_url']) ? htmlspecialchars($friend['avatar_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($friend['full_name']) . '&background=random&color=fff' ?>"
                    width="45" height="45" style="border-radius:50%">

                <div>
                    <b><?= htmlspecialchars($friend['full_name']) ?></b><br>
                    <span style="font-size:12px;color:#6c757d">Online</span>
                </div>
            </a>
        </div>

        <!-- messages -->
        <div class="chat-messages" id="chatMessages">

            <?php if (empty($messages)): ?>
                <p class="text-muted text-center">Mulai percakapan…</p>
            <?php endif; ?>

            <?php foreach ($messages as $msg): ?>
                <div class="message-item <?= $msg['sender_id'] == $current_user_id ? 'sent' : 'received' ?>"
                    data-id="<?= $msg['id'] ?>">
                    <div>
                        <div class="message-bubble">
                            <?= nl2br(htmlspecialchars($msg['message'])) ?>
                        </div>
                        <div class="message-time"
                            style="<?= $msg['sender_id'] == $current_user_id ? 'text-align:right' : '' ?>">
                            <?= date('H:i', strtotime($msg['created_at'])) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

        <!-- input -->
        <div class="chat-input">
            <form method="POST" style="display:flex;gap:10px;width:100%">
                <input type="text" name="message" class="input-box" placeholder="Ketik pesan…" autofocus required>
                <button class="btn-send">Kirim</button>
            </form>
        </div>

    </div>

    <script>
        // auto scroll
        const box = document.getElementById("chatMessages");
        box.scrollTop = box.scrollHeight;

        // Get last message ID
        let lastMessageId = 0;
        const items = box.querySelectorAll('.message-item[data-id]');
        if (items.length > 0) {
            lastMessageId = parseInt(items[items.length - 1].getAttribute('data-id')) || 0;
        }

        // AJAX polling
        function fetchNew() {
            const fid = <?= $friend_id ?>;
            const uid = <?= $current_user_id ?>;

            fetch(`get_messages.php?friend_id=${fid}&last_id=${lastMessageId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        data.messages.forEach(m => {
                            const div = document.createElement('div');
                            div.className = 'message-item ' + (m.sender_id == uid ? 'sent' : 'received');
                            div.dataset.id = m.id;

                            const wrap = document.createElement('div');
                            const bubble = document.createElement('div');
                            bubble.className = 'message-bubble';
                            bubble.textContent = m.message;

                            const time = document.createElement('div');
                            time.className = 'message-time';
                            time.style = m.sender_id == uid ? 'text-align:right' : '';
                            const d = new Date(m.created_at);
                            time.textContent = d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0');

                            wrap.appendChild(bubble);
                            wrap.appendChild(time);
                            div.appendChild(wrap);
                            box.appendChild(div);

                            lastMessageId = m.id;
                        });
                        box.scrollTop = box.scrollHeight;
                    }
                })
                .catch(e => console.error(e));
        }

        setInterval(fetchNew, 3000);

        // submit on enter
        document.querySelector(".input-box").addEventListener("keydown", e => {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                e.target.form.submit();
            }
        });
    </script>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>