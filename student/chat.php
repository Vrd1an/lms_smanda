<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Get all conversations (friends with messages)
$stmt = $pdo->prepare("
    SELECT 
        u.id, u.full_name, u.avatar_url,
        (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count,
        (SELECT message FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages WHERE (sender_id = u.id AND receiver_id = ?) OR (sender_id = ? AND receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) as last_message_time
    FROM users u
    WHERE u.id IN (
        SELECT CASE WHEN f.user_id = ? THEN f.friend_id ELSE f.user_id END
        FROM friendships f
        WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted'
    )
    AND EXISTS (
        SELECT 1 FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id)
    )
    ORDER BY last_message_time DESC
");
$stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id]);
$conversations = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .container {
            max-width: 900px;
        }

        .page-header-styled {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-top: 2rem;
        }

        .page-header-styled h1 {
            font-size: 24px;
            font-weight: 800;
            margin: 0;
            color: #2d3748;
        }

        .chat-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e3e6f0;
        }

        .conversation-item {
            padding: 1rem;
            border-bottom: 1px solid #f1f3f9;
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            transition: 0.2s;
        }

        .conversation-item:hover {
            background: #f8f9fc;
            padding-left: 1.5rem;
        }

        .conversation-item:last-child {
            border-bottom: none;
        }

        .conv-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            position: relative;
        }

        .unread-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74a3b;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
        }

        .conv-info {
            flex: 1;
        }

        .conv-name {
            font-weight: 700;
            color: #2d3748;
        }

        .conv-preview {
            font-size: 13px;
            color: #718096;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 300px;
        }

        .conv-time {
            font-size: 12px;
            color: #a0aec0;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-comments me-2" style="color: #4e73df;"></i>Messages</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="chat-card">
            <?php if (empty($conversations)): ?>
                <p class="text-muted text-center py-4">
                    Belum ada pesan. Mulai chat dengan teman di <a href="friends.php">Friend List</a>!
                </p>
            <?php else: ?>
                <?php foreach ($conversations as $conv):
                    $avatar = !empty($conv['avatar_url']) ? htmlspecialchars($conv['avatar_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($conv['full_name']) . '&background=random&color=fff&size=120';
                    ?>
                    <div class="conversation-item"
                        onclick="window.location.href='chat_window.php?friend_id=<?= $conv['id'] ?>'">
                        <div style="position: relative;">
                            <img src="<?= $avatar ?>" alt="Avatar" class="conv-avatar">
                            <?php if ($conv['unread_count'] > 0): ?>
                                <div class="unread-badge"><?= $conv['unread_count'] ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="conv-info">
                            <div class="conv-name"><?= htmlspecialchars($conv['full_name']) ?></div>
                            <div class="conv-preview"><?= htmlspecialchars($conv['last_message'] ?? '') ?></div>
                        </div>
                        <div class="conv-time">
                            <?= $conv['last_message_time'] ? date('H:i', strtotime($conv['last_message_time'])) : '' ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>