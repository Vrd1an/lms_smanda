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

// Get all achievements
$stmt = $pdo->prepare("SELECT * FROM achievements WHERE is_active = 1 ORDER BY sort_order ASC");
$stmt->execute();
$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unlocked achievements
$stmt = $pdo->prepare("
    SELECT achievement_id, unlocked_at 
    FROM student_achievements 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$unlocked = [];
while ($row = $stmt->fetch()) {
    $unlocked[$row['achievement_id']] = $row['unlocked_at'];
}

$progress = GamificationHelper::getStudentProgress($student_id);

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Achievements</title>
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
            max-width: 1200px;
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

        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .achievement-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .achievement-card.unlocked {
            border: 2px solid #48bb78;
        }

        .achievement-card.locked {
            opacity: 0.6;
            filter: grayscale(0.5);
        }

        .achievement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .achievement-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
        }

        .achievement-card.unlocked .achievement-icon {
            background: linear-gradient(135deg, #48bb78, #38a169);
        }

        .achievement-card.locked .achievement-icon {
            background: #cbd5e0;
            color: #a0aec0;
        }

        .achievement-name {
            font-size: 18px;
            font-weight: 700;
            color: #2d3748;
            text-align: center;
            margin-bottom: 8px;
        }

        .achievement-desc {
            text-align: center;
            color: #718096;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .achievement-reward {
            text-align: center;
            font-weight: 700;
            color: #4e73df;
            font-size: 16px;
        }

        .unlocked-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #48bb78;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .rarity-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .rarity-common {
            background: #a0aec0;
            color: white;
        }

        .rarity-rare {
            background: #4299e1;
            color: white;
        }

        .rarity-epic {
            background: #9f7aea;
            color: white;
        }

        .rarity-legendary {
            background: linear-gradient(135deg, #f6ad55, #ed8936);
            color: white;
        }

        .stats-summary {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-around;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 32px;
            font-weight: 800;
            color: #4e73df;
            margin: 0;
        }

        .stat-item p {
            color: #718096;
            margin: 0;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <h2><i class="fas fa-award"></i> Achievements</h2>
            <p class="text-muted mb-0">Koleksi pencapaian kamu</p>
        </div>

        <div class="stats-summary">
            <div class="stat-item">
                <h3>
                    <?= count($unlocked) ?>
                </h3>
                <p>Unlocked</p>
            </div>
            <div class="stat-item">
                <h3>
                    <?= count($achievements) - count($unlocked) ?>
                </h3>
                <p>Locked</p>
            </div>
            <div class="stat-item">
                <h3>
                    <?= round((count($unlocked) / count($achievements)) * 100) ?>%
                </h3>
                <p>Completion</p>
            </div>
        </div>

        <div class="achievement-grid">
            <?php foreach ($achievements as $achievement): ?>
                <?php $is_unlocked = isset($unlocked[$achievement['id']]); ?>
                <div class="achievement-card <?= $is_unlocked ? 'unlocked' : 'locked' ?>">
                    <span class="rarity-badge rarity-<?= $achievement['rarity'] ?>">
                        <?= $achievement['rarity'] ?>
                    </span>

                    <?php if ($is_unlocked): ?>
                        <span class="unlocked-badge">
                            <i class="fas fa-check"></i> Unlocked
                        </span>
                    <?php endif; ?>

                    <div class="achievement-icon">
                        <i class="<?= $achievement['icon'] ?>"></i>
                    </div>

                    <div class="achievement-name">
                        <?= htmlspecialchars($achievement['display_name']) ?>
                    </div>
                    <div class="achievement-desc">
                        <?= htmlspecialchars($achievement['description']) ?>
                    </div>

                    <?php if ($achievement['xp_reward'] > 0): ?>
                        <div class="achievement-reward">
                            <i class="fas fa-coins"></i> +
                            <?= number_format($achievement['xp_reward']) ?> XP
                        </div>
                    <?php endif; ?>

                    <?php if ($is_unlocked): ?>
                        <div class="text-center text-muted small mt-2">
                            Unlocked:
                            <?= date('d M Y', strtotime($unlocked[$achievement['id']])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>