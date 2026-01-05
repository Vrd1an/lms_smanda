<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/GamificationHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

GamificationHelper::init($pdo);

$student_id = $_SESSION['user_id'];
$my_progress = GamificationHelper::getStudentProgress($student_id);

// Get student's class for filtering
$stmt = $pdo->prepare("SELECT class FROM students WHERE user_id = ?");
$stmt->execute([$student_id]);
$my_class = $stmt->fetchColumn();

// Filter option - DEFAULT to class for fairer competition
$filter = $_GET['filter'] ?? 'class';
$leaderboard = GamificationHelper::getLeaderboard(50, $filter === 'class' ? $my_class : null);

// Find my rank
$my_rank = 0;
foreach ($leaderboard as $index => $student) {
    if ($student['student_id'] == $student_id) {
        $my_rank = $index + 1;
        break;
    }
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .dashboard {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .dashboard-header h2 {
            color: #2d3748;
            font-weight: 800;
            margin: 0 0 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .filter-tab {
            padding: 8px 20px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            background: white;
            color: #718096;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-tab.active {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            border-color: #4e73df;
        }

        .my-rank-card {
            background: linear-gradient(135deg, #f6c23e, #e0a800);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(246, 194, 62, 0.3);
        }

        .my-rank-card h4 {
            margin: 0;
            font-weight: 700;
        }

        .leaderboard-list {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 10px;
            transition: all 0.3s;
            background: #f8f9fa;
        }

        .leaderboard-item:hover {
            transform: translateX(5px);
            background: #e9ecef;
        }

        .leaderboard-item.me {
            background: linear-gradient(135deg, #e0f2fe, #bae6fd);
            border: 2px solid #0ea5e9;
        }

        .rank {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 18px;
            margin-right: 15px;
        }

        .rank-1 {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #2d3748;
        }

        .rank-2 {
            background: linear-gradient(135deg, #c0c0c0, #a8a8a8);
            color: white;
        }

        .rank-3 {
            background: linear-gradient(135deg, #cd7f32, #b87333);
            color: white;
        }

        .rank-other {
            background: #cbd5e0;
            color: #4a5568;
        }

        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            padding: 3px;
            background: var(--border-gradient);
        }

        .student-avatar-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #4e73df;
        }

        .student-info {
            flex: 1;
        }

        .student-name {
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }

        .student-class {
            font-size: 13px;
            color: #718096;
        }

        .student-stats {
            text-align: right;
        }

        .student-xp {
            font-weight: 700;
            color: #4e73df;
            font-size: 18px;
        }

        .student-level {
            font-size: 13px;
            color: #718096;
        }
    </style>
</head>

<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <h2><i class="fas fa-trophy"></i> Leaderboard</h2>
            <p class="text-muted mb-0">Lihat ranking siswa terbaik berdasarkan XP</p>

            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">
                    <i class="fas fa-globe"></i> Semua Siswa
                </a>
                <a href="?filter=class" class="filter-tab <?= $filter === 'class' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Kelas Saya (
                    <?= htmlspecialchars($my_class) ?>)
                </a>
            </div>
        </div>

        <?php if ($my_rank > 0): ?>
            <div class="my-rank-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h4><i class="fas fa-medal"></i> Peringkat Kamu</h4>
                        <p class="mb-0">Kamu berada di posisi #
                            <?= $my_rank ?>
                        </p>
                    </div>
                    <div class="text-end">
                        <div class="student-xp" style="color: white;">
                            <?= number_format($my_progress['total_xp']) ?> XP
                        </div>
                        <div class="student-level" style="color: rgba(255,255,255,0.9);">Level
                            <?= $my_progress['current_level'] ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="leaderboard-list">
            <?php if (empty($leaderboard)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>Belum ada data leaderboard</p>
                </div>
            <?php else: ?>
                <?php foreach ($leaderboard as $index => $student): ?>
                    <?php
                    $rank_num = $index + 1;
                    $is_me = ($student['student_id'] == $student_id);
                    $rank_class = $rank_num <= 3 ? "rank-$rank_num" : "rank-other";
                    ?>
                    <div class="leaderboard-item <?= $is_me ? 'me' : '' ?>">
                        <div class="rank <?= $rank_class ?>">
                            <?php if ($rank_num == 1): ?>
                                <i class="fas fa-crown"></i>
                            <?php elseif ($rank_num == 2): ?>
                                <i class="fas fa-medal"></i>
                            <?php elseif ($rank_num == 3): ?>
                                <i class="fas fa-award"></i>
                            <?php else: ?>
                                <?= $rank_num ?>
                            <?php endif; ?>
                        </div>

                        <div class="student-avatar"
                            style="--border-gradient: <?= $student['css_gradient'] ?? 'linear-gradient(135deg, #cd7f32, #b87333)' ?>;">
                            <div class="student-avatar-inner">
                                <?= strtoupper(substr($student['full_name'], 0, 2)) ?>
                            </div>
                        </div>

                        <div class="student-info">
                            <div class="student-name">
                                <?= htmlspecialchars($student['full_name']) ?>
                                <?= $is_me ? '<span class="badge bg-primary ms-2">Kamu</span>' : '' ?>
                            </div>
                            <div class="student-class">Kelas
                                <?= htmlspecialchars($student['class']) ?>
                            </div>
                        </div>

                        <div class="student-stats">
                            <div class="student-xp">
                                <?= number_format($student['total_xp']) ?> XP
                            </div>
                            <div class="student-level">Level
                                <?= $student['current_level'] ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>