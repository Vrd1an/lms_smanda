<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];

// Get accepted friends
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.avatar_url, s.class
    FROM friendships f
    JOIN users u ON u.id = CASE WHEN f.user_id = ? THEN f.friend_id ELSE f.user_id END
    LEFT JOIN students s ON s.user_id = u.id
    WHERE (f.user_id = ? OR f.friend_id = ?) AND f.status = 'accepted'
    ORDER BY u.full_name
");
$stmt->execute([$current_user_id, $current_user_id, $current_user_id]);
$friends = $stmt->fetchAll();

// Get pending requests (received)
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.avatar_url, s.class, f.id as friendship_id
    FROM friendships f
    JOIN users u ON u.id = f.user_id
    LEFT JOIN students s ON s.user_id = u.id
    WHERE f.friend_id = ? AND f.status = 'pending'
    ORDER BY f.created_at DESC
");
$stmt->execute([$current_user_id]);
$requests = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Teman Saya</title>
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

        .friends-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e3e6f0;
        }

        .friend-item {
            padding: 1rem;
            border-bottom: 1px solid #f1f3f9;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .friend-item:last-child {
            border-bottom: none;
        }

        .friend-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .friend-info {
            flex: 1;
        }

        .friend-name {
            font-weight: 700;
            color: #2d3748;
        }

        .friend-class {
            font-size: 12px;
            color: #718096;
        }

        .btn-chat {
            background: #4e73df;
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-accept {
            background: #1cc88a;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
        }

        .btn-decline {
            background: #e74a3b;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-user-friends me-2" style="color: #4e73df;"></i>Teman Saya</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <!-- Friend Requests -->
        <?php if (!empty($requests)): ?>
            <div class="friends-card">
                <h4><i class="fas fa-user-plus me-2" style="color: #f6c23e;"></i>Friend Requests (<?= count($requests) ?>)
                </h4>
                <?php foreach ($requests as $req):
                    $avatar = !empty($req['avatar_url']) ? htmlspecialchars($req['avatar_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($req['full_name']) . '&background=random&color=fff&size=120';
                    ?>
                    <div class="friend-item">
                        <img src="<?= $avatar ?>" alt="Avatar" class="friend-avatar">
                        <div class="friend-info">
                            <div class="friend-name"><?= htmlspecialchars($req['full_name']) ?></div>
                            <div class="friend-class"><?= htmlspecialchars($req['class'] ?? 'N/A') ?></div>
                        </div>
                        <form method="POST" action="accept_friend.php" style="display: inline;">
                            <input type="hidden" name="friendship_id" value="<?= $req['friendship_id'] ?>">
                            <button type="submit" class="btn-accept"><i class="fas fa-check me-1"></i>Accept</button>
                        </form>
                        <form method="POST" action="decline_friend.php" style="display: inline;">
                            <input type="hidden" name="friendship_id" value="<?= $req['friendship_id'] ?>">
                            <button type="submit" class="btn-decline"><i class="fas fa-times me-1"></i>Decline</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Friends List -->
        <div class="friends-card">
            <h4><i class="fas fa-users me-2" style="color: #4e73df;"></i>Teman Saya (<?= count($friends) ?>)</h4>
            <?php if (empty($friends)): ?>
                <p class="text-muted text-center py-4">Belum ada teman. Cari teman di <a href="search_users.php">Search
                        Users</a>!</p>
            <?php else: ?>
                <?php foreach ($friends as $friend):
                    $avatar = !empty($friend['avatar_url']) ? htmlspecialchars($friend['avatar_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($friend['full_name']) . '&background=random&color=fff&size=120';
                    $returnUrl = urlencode($_SERVER['REQUEST_URI']);
                    ?>
                    <div class="friend-item">
                        <a href="view_profile.php?user_id=<?= $friend['id'] ?>&return=<?= $returnUrl ?>"
                            style="display: flex; align-items: center; gap: 1rem; flex: 1; text-decoration: none; color: inherit;">
                            <img src="<?= $avatar ?>" alt="Avatar" class="friend-avatar">
                            <div class="friend-info">
                                <div class="friend-name"><?= htmlspecialchars($friend['full_name']) ?></div>
                                <div class="friend-class"><?= htmlspecialchars($friend['class'] ?? 'N/A') ?></div>
                            </div>
                        </a>

                        <a href="chat_window.php?friend_id=<?= $friend['id'] ?>" class="btn-chat">
                            <i class="fas fa-comment me-1"></i>Chat
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>