<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/GamificationHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

GamificationHelper::init($pdo);
$current_user_id = $_SESSION['user_id'];

// Get all students with their XP  
$stmt = $pdo->query("
    SELECT u.id, u.full_name, u.avatar_url, s.class
    FROM users u
    LEFT JOIN students s ON s.user_id = u.id
    WHERE u.role = 'student'
");
$all_students = $stmt->fetchAll();

// Calculate XP and level for each
$leaderboard = [];
foreach ($all_students as $student) {
    $progress = GamificationHelper::getStudentProgress($student['id']);
    $leaderboard[] = [
        'user_id' => $student['id'],
        'full_name' => $student['full_name'],
        'avatar_url' => $student['avatar_url'],
        'class' => $student['class'],
        'total_xp' => $progress['total_xp'],
        'level' => $progress['current_level'],
        'is_current_user' => ($student['id'] == $current_user_id)
    ];
}

// Sort by XP descending
usort($leaderboard, function ($a, $b) {
    return $b['total_xp'] - $a['total_xp'];
});

// Add rank
foreach ($leaderboard as $key => &$entry) {
    $entry['rank'] = $key + 1;
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Leaderboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .container {
            max-width: 1000px;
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

        .leaderboard-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e3e6f0;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background: #f8f9fc;
            color: #4e73df;
            font-weight: 700;
            border: none;
            padding: 1rem;
        }

        .table td {
            vertical-align: middle;
            border-color: #f1f3f9;
            padding: 1rem;
        }

        .table tbody tr {
            transition: all 0.2s;
            cursor: pointer;
        }

        .table tbody tr:hover {
            background: #f8f9fc;
        }

        .rank-cell {
            font-weight: 800;
            color: #4e73df;
            font-size: 18px;
        }

        .avatar-sm {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .current-user-row {
            background: #e8f4fd !important;
            font-weight: 700;
        }

        .level-badge {
            background: linear-gradient(135deg, #f6c23e, #f0a71a);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        .xp-text {
            color: #4e73df;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-trophy me-2" style="color: #f6c23e;"></i>Leaderboard</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="leaderboard-card">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th width="80">Rank</th>
                        <th width="60"></th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Level</th>
                        <th>Total XP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leaderboard as $player):
                        $avatar = !empty($player['avatar_url'])
                            ? htmlspecialchars($player['avatar_url'])
                            : 'https://ui-avatars.com/api/?name=' . urlencode($player['full_name']) . '&background=random&color=fff&size=80';
                        $rowClass = $player['is_current_user'] ? 'current-user-row' : '';
                        $returnUrl = urlencode($_SERVER['REQUEST_URI']);
                        ?>
                        <tr class="<?= $rowClass ?>"
                            onclick="window.location.href='view_profile.php?user_id=<?= $player['user_id'] ?>&return=<?= $returnUrl ?>'">
                            <td class="rank-cell">#<?= $player['rank'] ?></td>
                            <td><img src="<?= $avatar ?>" alt="Avatar" class="avatar-sm"></td>
                            <td>
                                <?= htmlspecialchars($player['full_name']) ?>
                                <?php if ($player['is_current_user']): ?>
                                    <span class="badge bg-primary ms-2">YOU</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($player['class'] ?? '-') ?></td>
                            <td><span class="level-badge">Lv <?= $player['level'] ?></span></td>
                            <td class="xp-text"><?= number_format($player['total_xp']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>