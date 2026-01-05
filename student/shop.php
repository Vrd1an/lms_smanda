<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/GamificationHelper.php';
require_once '../includes/BreadcrumbHelper.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

GamificationHelper::init($pdo);

$student_id = $_SESSION['user_id'];
$progress = GamificationHelper::getStudentProgress($student_id);

// Build breadcrumb
BreadcrumbHelper::add('Dashboard', 'dashboard.php');
BreadcrumbHelper::add('Border Shop');

// Handle purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purchase_border'])) {
    $border_id = (int) $_POST['border_id'];
    $result = GamificationHelper::unlockBorder($student_id, $border_id);

    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        // Refresh progress
        $progress = GamificationHelper::getStudentProgress($student_id);
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header("Location: shop.php");
    exit();
}

// Handle set active border
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_active_border'])) {
    $border_id = (int) $_POST['border_id'];
    if (GamificationHelper::setActiveBorder($student_id, $border_id)) {
        $_SESSION['success'] = "Border berhasil diaktifkan!";
    } else {
        $_SESSION['error'] = "Gagal mengaktifkan border.";
    }

    header('Location: shop.php');
    exit();
}

// Get all borders
$stmt = $pdo->prepare("SELECT * FROM borders WHERE is_active = 1 ORDER BY sort_order ASC");
$stmt->execute();
$borders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's unlocked borders
$stmt = $pdo->prepare("SELECT border_id FROM student_borders WHERE student_id = ?");
$stmt->execute([$student_id]);
$unlocked = $stmt->fetchAll(PDO::FETCH_COLUMN);

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Border Shop</title>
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
            max-width: 1400px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-header h2 {
            color: #2d3748;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .xp-widget {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            padding: 15px 25px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .xp-widget i {
            font-size: 24px;
        }

        .xp-info h4 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
        }

        .xp-info p {
            margin: 0;
            font-size: 14px;
            opacity: 0.9;
        }

        .shop-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .border-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .border-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .border-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            padding: 5px;
            background: var(--border-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .border-preview-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: #4e73df;
        }

        .border-name {
            font-size: 20px;
            font-weight: 700;
            color: #2d3748;
            text-align: center;
            margin-bottom: 10px;
        }

        .border-desc {
            text-align: center;
            color: #718096;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .border-cost {
            text-align: center;
            font-size: 18px;
            font-weight: 700;
            color: #4e73df;
            margin-bottom: 15px;
        }

        .rarity-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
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

        .btn-buy {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            transition: all 0.3s;
        }

        .btn-buy:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.4);
        }

        .btn-owned {
            background: #48bb78;
        }

        .btn-active {
            background: #f6c23e;
            color: #2d3748;
        }

        .btn-locked {
            background: #cbd5e0;
            color: #718096;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-store"></i> Border Shop</h2>
                <p class="text-muted mb-0">Beli border keren dengan XP kamu!</p>
            </div>
            <div class="xp-widget">
                <i class="fas fa-coins"></i>
                <div class="xp-info">
                    <h4>
                        <?= number_format($progress['total_xp']) ?> XP
                    </h4>
                    <p>Level
                        <?= $progress['current_level'] ?>
                    </p>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 15px;">
                <i class="fas fa-check-circle me-2"></i>
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 15px;">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="shop-grid">
            <?php foreach ($borders as $border): ?>
                <?php
                $is_unlocked = in_array($border['id'], $unlocked);
                $is_active = ($border['id'] == $progress['current_border_id']);
                $can_afford = ($progress['total_xp'] >= $border['xp_cost']);
                $level_met = ($progress['current_level'] >= $border['unlock_level']);
                ?>
                <div class="border-card">
                    <span class="rarity-badge rarity-<?= $border['rarity'] ?>">
                        <?= $border['rarity'] ?>
                    </span>

                    <div class="border-preview" style="--border-gradient: <?= $border['css_gradient'] ?>;">
                        <div class="border-preview-inner">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>

                    <div class="border-name">
                        <?= htmlspecialchars($border['display_name']) ?>
                    </div>
                    <div class="border-desc">
                        <?= htmlspecialchars($border['description']) ?>
                    </div>

                    <?php if (!$is_unlocked): ?>
                        <div class="border-cost">
                            <i class="fas fa-coins"></i>
                            <?= number_format($border['xp_cost']) ?> XP
                        </div>
                        <div class="text-center text-muted small mb-3">
                            Unlock Level:
                            <?= $border['unlock_level'] ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_active): ?>
                        <button class="btn btn-active" disabled>
                            <i class="fas fa-check"></i> Sedang Digunakan
                        </button>
                    <?php elseif ($is_unlocked): ?>
                        <form method="POST">
                            <input type="hidden" name="border_id" value="<?= $border['id'] ?>">
                            <button type="submit" name="set_active" class="btn btn-owned">
                                <i class="fas fa-check-circle"></i> Gunakan Border Ini
                            </button>
                        </form>
                    <?php elseif ($can_afford && $level_met): ?>
                        <form method="POST"
                            onsubmit="return confirm('Beli border ini dengan <?= number_format($border['xp_cost']) ?> XP?');">
                            <input type="hidden" name="border_id" value="<?= $border['id'] ?>">
                            <button type="submit" name="buy_border" class="btn btn-buy">
                                <i class="fas fa-shopping-cart"></i> Beli Sekarang
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-locked" disabled>
                            <i class="fas fa-lock"></i>
                            <?php if (!$level_met): ?>
                                Level
                                <?= $border['unlock_level'] ?> Required
                            <?php else: ?>
                                XP Tidak Cukup
                            <?php endif; ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>