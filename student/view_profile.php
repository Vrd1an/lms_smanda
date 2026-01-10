<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/GamificationHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$profile_user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : $current_user_id;

// Get profile user data
$stmt = $pdo->prepare("
    SELECT u.*, s.class, s.nis 
    FROM users u
    LEFT JOIN students s ON s.user_id = u.id
    WHERE u.id = ? AND u.role = 'student'
");
$stmt->execute([$profile_user_id]);
$profile_user = $stmt->fetch();

if (!$profile_user) {
    $_SESSION['error'] = "User tidak ditemukan";
    header('Location: dashboard.php');
    exit();
}

// Get gamification stats
GamificationHelper::init($pdo);
$stats = GamificationHelper::getStudentProgress($profile_user_id);

// Get friendship status
$friendship_status = null;
$is_request_sender = false;
if ($profile_user_id != $current_user_id) {
    $stmt = $pdo->prepare("
        SELECT status, user_id FROM friendships 
        WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
    ");
    $stmt->execute([$current_user_id, $profile_user_id, $profile_user_id, $current_user_id]);
    $friendship = $stmt->fetch();
    if ($friendship) {
        $friendship_status = $friendship['status'];
        $is_request_sender = ($friendship['user_id'] == $current_user_id);
    }
}

// Get recent achievements
$stmt = $pdo->prepare("
    SELECT a.title, s.score, s.submitted_at 
    FROM submissions s
    JOIN assignments a ON a.id = s.assignment_id
    WHERE s.student_id = ? AND s.score IS NOT NULL
    ORDER BY s.submitted_at DESC
    LIMIT 5
");
$stmt->execute([$profile_user_id]);
$recent_achievements = $stmt->fetchAll();

// Get attendance rate
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT ar.id) as total_attended,
        COUNT(DISTINCT a.id) as total_sessions
    FROM enrollments e
    LEFT JOIN attendances a ON a.course_id = e.course_id
    LEFT JOIN attendance_records ar ON ar.attendance_id = a.id AND ar.student_id = e.student_id
    WHERE e.student_id = ?
");
$stmt->execute([$profile_user_id]);
$attendance = $stmt->fetch();
$attendance_rate = $attendance['total_sessions'] > 0
    ? round(($attendance['total_attended'] / $attendance['total_sessions']) * 100)
    : 0;

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?= htmlspecialchars($profile_user['full_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            padding-bottom: 3rem;
        }

        .page-header-styled {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 20px 40px;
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

        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .profile-header {
            background: linear-gradient(135deg, #4e73df, #224abe);
            height: 200px;
            position: relative;
        }

        .avatar-section {
            position: relative;
            margin-top: -75px;
            text-align: center;
            padding: 0 2rem;
        }

        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 6px solid white;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.2);
            object-fit: cover;
            background: white;
        }

        .level-badge {
            display: inline-block;
            background: linear-gradient(135deg, #f6c23e, #f0a71a);
            color: white;
            padding: 6px 14px;
            border-radius: 16px;
            font-weight: 700;
            font-size: 13px;
            box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3);
            margin-top: 10px;
        }

        .profile-name {
            font-size: 32px;
            font-weight: 800;
            color: #2d3748;
            margin-top: 1rem;
            margin-bottom: 0.25rem;
        }

        .profile-class {
            color: #718096;
            font-size: 15px;
            font-weight: 500;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1.5rem;
            padding: 2.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            border: 1px solid #edf2f7;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #4e73df;
        }

        .stat-label {
            font-size: 11px;
            color: #718096;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 0.5rem;
            letter-spacing: 0.5px;
        }

        .achievements-section {
            padding: 2.5rem;
            background: #f8fafc;
            border-top: 1px solid #edf2f7;
        }

        .section-title {
            font-size: 20px;
            font-weight: 800;
            color: #2d3748;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .achievement-item {
            background: white;
            padding: 1.25rem;
            border-radius: 15px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #edf2f7;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .action-buttons {
            padding: 0 2.5rem 2.5rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-action {
            flex: 1;
            min-width: 150px;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
            border: none;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
        }

        .btn-add-friend {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
        }

        .btn-add-friend:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(78, 115, 223, 0.3);
        }

        .btn-chat {
            background: linear-gradient(135deg, #1cc88a, #14a56a);
            color: white;
        }

        .btn-chat:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(28, 200, 138, 0.3);
        }

        .btn-unfriend {
            background: #f7fafc;
            color: #e74a3b;
            border: 1px solid #fed7d7;
        }

        .btn-unfriend:hover {
            background: #fff5f5;
            color: #c53030;
        }

        .pending-badge {
            background: #fefcbf;
            color: #b7791f;
            padding: 12px 24px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            flex: 1;
            text-align: center;
            border: 1px solid #faf089;
        }

        .btn-back-styled {
            background: white;
            color: #4e73df;
            border: 1px solid #e3e6f0;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back-styled:hover {
            background: #f8f9fc;
            color: #224abe;
            transform: translateX(-5px);
        }
    </style>
</head>

<body>
    <div class="profile-container">
        <?php
        $return_url = isset($_GET['return']) ? urldecode($_GET['return']) : 'dashboard.php';
        ?>
        <div class="page-header-styled">
            <h1><i class="fas fa-user-circle me-2" style="color: #4e73df;"></i>Profil Siswa</h1>
            <a href="<?= htmlspecialchars($return_url) ?>" class="btn-back-styled">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <div class="profile-card">
            <!-- Avatar Section -->
            <div class="avatar-section" style="margin-top: 0; padding-top: 3rem;">
                <?php
                $avatar_url = !empty($profile_user['avatar_url'])
                    ? htmlspecialchars($profile_user['avatar_url'])
                    : 'https://ui-avatars.com/api/?name=' . urlencode($profile_user['full_name']) . '&background=random&color=fff&size=300';
                ?>
                <div style="position: relative; display: inline-block;">
                    <img src="<?= $avatar_url ?>" alt="Avatar" class="profile-avatar" style="border-color: #f8fafc;">
                </div>
                <div class="profile-name"><?= htmlspecialchars($profile_user['full_name']) ?></div>
                <div class="level-badge" style="position: static; margin-top: 10px;">
                    <i class="fas fa-star me-1"></i>Level <?= $stats['current_level'] ?>
                </div>
                <div class="profile-class" style="margin-top: 5px;">
                    <?= htmlspecialchars($profile_user['class'] ?? 'N/A') ?> •
                    NIS: <?= htmlspecialchars($profile_user['nis'] ?? '-') ?>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= number_format($stats['total_xp']) ?></div>
                    <div class="stat-label">Total XP</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $stats['current_level'] ?></div>
                    <div class="stat-label">Level</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $attendance_rate ?>%</div>
                    <div class="stat-label">Kehadiran</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= count($recent_achievements) ?></div>
                    <div class="stat-label">Achievements</div>
                </div>
            </div>

            <!-- Action Buttons (only if viewing other user) -->
            <?php if ($profile_user_id != $current_user_id): ?>
                <div class="action-buttons">
                    <?php if ($friendship_status === null): ?>
                        <form method="POST" action="add_friend.php" style="flex: 1;">
                            <input type="hidden" name="friend_id" value="<?= $profile_user_id ?>">
                            <button type="submit" class="btn-action btn-add-friend w-100">
                                <i class="fas fa-user-plus me-2"></i>Tambah Teman
                            </button>
                        </form>
                    <?php elseif ($friendship_status === 'pending'): ?>
                        <?php if ($is_request_sender): ?>
                            <form method="POST" action="cancel_friend_request.php" style="flex: 1;">
                                <input type="hidden" name="friend_id" value="<?= $profile_user_id ?>">
                                <button type="submit" class="btn-action btn-unfriend w-100"
                                    onclick="return confirm('Batalkan friend request?')">
                                    <i class="fas fa-times me-2"></i>Batalkan Request
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="pending-badge">
                                <i class="fas fa-clock me-1"></i>Menunggu Anda Approve
                            </div>
                        <?php endif; ?>
                    <?php elseif ($friendship_status === 'accepted'): ?>
                        <a href="chat_window.php?friend_id=<?= $profile_user_id ?>" class="btn-action btn-chat">
                            <i class="fas fa-comment me-2"></i>Kirim Pesan
                        </a>
                        <form method="POST" action="remove_friend.php" style="flex: 1;">
                            <input type="hidden" name="friend_id" value="<?= $profile_user_id ?>">
                            <button type="submit" class="btn-action btn-unfriend w-100"
                                onclick="return confirm('Yakin unfriend?')">
                                <i class="fas fa-user-times me-2"></i>Unfriend
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Pencapaian Terbaru -->
            <div class="achievements-section">
                <div class="section-title">
                    <i class="fas fa-trophy" style="color: #f6c23e;"></i>
                    Pencapaian Terbaru
                </div>
                <?php if (empty($recent_achievements)): ?>
                    <p class="text-muted text-center py-4">Belum ada pencapaian terbaru</p>
                <?php else: ?>
                    <?php foreach ($recent_achievements as $achievement): ?>
                        <div class="achievement-item">
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: #2d3748; font-size: 15px;">
                                    <?= htmlspecialchars($achievement['title']) ?>
                                </div>
                                <div style="font-size: 13px; color: #718096; margin-top: 2px;">
                                    <i class="fas fa-calendar-alt me-1" style="font-size: 11px;"></i>
                                    <?= date('d M Y', strtotime($achievement['submitted_at'])) ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 20px; font-weight: 800; color: #4e73df;">
                                    <?= $achievement['score'] ?>
                                </div>
                                <div style="font-size: 9px; font-weight: 700; color: #cbd5e0; text-transform: uppercase;">Points
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>