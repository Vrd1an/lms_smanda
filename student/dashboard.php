<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../../login.php');
    exit();
}

// Get counts for student dashboard
$student_id = $_SESSION['user_id'];

// Check email for notification
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$student_id]);
$user_email = $stmt->fetchColumn();

// GAMIFICATION: Initialize and track login streak
require_once '../includes/GamificationHelper.php';
GamificationHelper::init($pdo);
GamificationHelper::updateLoginStreak($student_id);
$progress = GamificationHelper::getStudentProgress($student_id);

try {
    // Count enrolled courses
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM enrollments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $course_count = $stmt->fetch()['total'];

    // Count assignments in enrolled courses
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT a.id) as total 
        FROM assignments a
        INNER JOIN enrollments e ON e.course_id = a.course_id
        WHERE e.student_id = ?
    ");
    $stmt->execute([$student_id]);
    $assignment_count = $stmt->fetch()['total'];

    // Count submitted assignments (with actual submission)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM submissions 
        WHERE student_id = ? AND submitted_at IS NOT NULL
    ");
    $stmt->execute([$student_id]);
    $submitted_count = $stmt->fetch()['total'];

} catch (PDOException $e) {
    // Handle database errors
    error_log("Database error: " . $e->getMessage());
    $course_count = 0;
    $assignment_count = 0;
    $submitted_count = 0;
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
            --danger-red: #e74a3b;
            --info-blue: #36b9cc;
            --secondary-gray: #858796;
            --light-bg: #f8f9fc;
            --border-color: #e3e6f0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
        }

        .dashboard {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .dashboard-header {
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
        }

        .dashboard-header h2 {
            font-size: 28px;
            color: #2d3748;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .dashboard-header h2 i {
            color: var(--primary-blue);
        }

        .user-welcome {
            text-align: right;
        }

        .user-welcome h4 {
            margin: 0;
            color: #4a5568;
            font-weight: 700;
            font-size: 18px;
        }

        .user-welcome p {
            margin: 0;
            color: #718096;
            font-size: 14px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 30px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 65px;
            height: 65px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }

        .stat-card.courses .stat-icon {
            background: #e0e7ff;
            color: #4e73df;
        }

        .stat-card.assignments .stat-icon {
            background: #dcfce7;
            color: #1cc88a;
        }

        .stat-card.submissions .stat-icon {
            background: #fef3c7;
            color: #f6c23e;
        }

        .stat-content h3 {
            color: #718096;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .stat-content p {
            font-size: 32px;
            font-weight: 800;
            color: #2d3748;
            margin: 0;
            line-height: 1;
        }

        .stat-content .stat-label {
            font-size: 13px;
            color: #a0aec0;
            margin-top: 5px;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .link-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 25px;
            border-radius: 20px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .link-card:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateX(10px);
            color: white;
        }

        .link-icon {
            width: 50px;
            height: 50px;
            background: white;
            color: #764ba2;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .link-info h4 {
            margin: 0;
            font-weight: 700;
            font-size: 18px;
        }

        .link-info p {
            margin: 0;
            font-size: 14px;
            opacity: 0.8;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
                padding: 30px 20px;
            }

            .user-welcome {
                text-align: center;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <h2><i class="fas fa-rocket"></i> Student Hub</h2>
            <div class="user-welcome">
                <h4>Halo, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h4>
                <p>Siap untuk berpetualang hari ini?</p>
            </div>
        </div>

        <?php if (empty($user_email)): ?>
            <style>
                .alert-premium {
                    background: rgba(255, 255, 255, 0.95);
                    border-radius: 20px;
                    padding: 25px;
                    display: flex;
                    align-items: center;
                    gap: 20px;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
                    border-left: 6px solid #f6c23e;
                    position: relative;
                    backdrop-filter: blur(10px);
                    margin-bottom: 30px;
                    animation: slideDown 0.6s cubic-bezier(0.16, 1, 0.3, 1);
                }

                .alert-icon {
                    width: 60px;
                    height: 60px;
                    background: #fff8e1;
                    color: #f6c23e;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 28px;
                    flex-shrink: 0;
                    box-shadow: 0 5px 15px rgba(246, 194, 62, 0.2);
                }

                .alert-content h4 {
                    color: #2d3748;
                    font-weight: 800;
                    margin-bottom: 5px;
                    font-size: 18px;
                }

                .alert-content p {
                    color: #4a5568;
                    margin-bottom: 15px;
                    font-size: 14px;
                    line-height: 1.5;
                }

                .btn-alert {
                    background: linear-gradient(135deg, #f6c23e 0%, #e0a800 100%);
                    color: white;
                    padding: 10px 25px;
                    border-radius: 30px;
                    font-weight: 700;
                    text-decoration: none;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    font-size: 14px;
                    box-shadow: 0 4px 15px rgba(246, 194, 62, 0.4);
                    transition: all 0.3s ease;
                    border: none;
                }

                .btn-alert:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 6px 20px rgba(246, 194, 62, 0.5);
                    color: white;
                }

                .btn-close-custom {
                    position: absolute;
                    top: 20px;
                    right: 20px;
                    background: none;
                    border: none;
                    font-size: 20px;
                    color: #a0aec0;
                    cursor: pointer;
                    transition: color 0.2s;
                }

                .btn-close-custom:hover {
                    color: #4a5568;
                }

                @keyframes slideDown {
                    from {
                        opacity: 0;
                        transform: translateY(-20px);
                    }

                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            </style>

            <?php if (empty($user_email)): ?>
                <div class="alert-premium">
                    <div class="alert-icon">
                        <i class="fas fa-envelope-open-text"></i>
                    </div>
                    <div class="alert-content">
                        <h4>Lengkapi Profil Anda</h4>
                        <p>Email belum terdaftar di akun ini. Tambahkan email sekarang untuk menerima notifikasi materi dan
                            tugas penting secara real-time.</p>
                        <a href="profile.php" class="btn-alert">
                            <i class="fas fa-user-edit"></i> Lengkapi Sekarang
                        </a>
                    </div>
                    <button type="button" class="btn-close-custom" onclick="this.parentElement.remove();">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            <?php endif; ?>
        <?php endif; ?>


        <!-- XP PROGRESS WIDGET - PREMIUM DESIGN -->
        <div class="xp-widget-card mb-4">
            <div class="xp-widget-inner">
                <div class="xp-header">
                    <div class="level-badge">
                        <i class="fas fa-star"></i>
                        <span>Level <?= $progress['current_level'] ?></span>
                    </div>
                    <div class="xp-total">
                        <div class="xp-number"><?= number_format($progress['total_xp']) ?></div>
                        <div class="xp-label">Total XP</div>
                    </div>
                </div>
                <div class="xp-progress-wrapper">
                    <div class="xp-progress-bar-container">
                        <div class="xp-progress-bar" style="width: <?= $progress['level_progress'] ?>%">
                            <span class="progress-glow"></span>
                        </div>
                    </div>
                    <div class="xp-progress-info">
                        <span><?= number_format($progress['total_xp']) ?> XP</span>
                        <span><?= number_format($progress['xp_for_next_level']) ?> XP</span>
                    </div>
                </div>
            </div>
        </div>

        <style>
            .xp-widget-card {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 20px;
                padding: 3px;
                box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4);
                animation: pulse-glow 3s ease-in-out infinite;
            }

            @keyframes pulse-glow {

                0%,
                100% {
                    box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4);
                }

                50% {
                    box-shadow: 0 10px 50px rgba(102, 126, 234, 0.6);
                }
            }

            .xp-widget-inner {
                background: rgba(255, 255, 255, 0.98);
                border-radius: 18px;
                padding: 25px;
            }

            .xp-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
            }

            .level-badge {
                background: linear-gradient(135deg, #667eea, #764ba2);
                color: white;
                padding: 12px 24px;
                border-radius: 15px;
                display: flex;
                align-items: center;
                gap: 10px;
                font-weight: 800;
                font-size: 18px;
                box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            }

            .level-badge i {
                font-size: 20px;
                color: #ffd700;
                filter: drop-shadow(0 0 5px rgba(255, 215, 0, 0.5));
            }

            .xp-total {
                text-align: right;
            }

            .xp-number {
                font-size: 42px;
                font-weight: 900;
                background: linear-gradient(135deg, #667eea, #764ba2);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                line-height: 1;
            }

            .xp-label {
                font-size: 13px;
                color: #718096;
                font-weight: 700;
                text-transform: uppercase;
                margin-top: 5px;
                letter-spacing: 1px;
            }

            .xp-progress-wrapper {
                background: #f8f9fc;
                padding: 15px;
                border-radius: 12px;
                border: 2px solid #e9ecef;
            }

            .xp-progress-bar-container {
                background: #e9ecef;
                height: 16px;
                border-radius: 10px;
                overflow: hidden;
                position: relative;
                margin-bottom: 10px;
                box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .xp-progress-bar {
                height: 100%;
                background: linear-gradient(90deg, #f6c23e, #f4a261, #f6c23e);
                background-size: 200% 100%;
                border-radius: 10px;
                position: relative;
                transition: width 0.5s ease;
                animation: shimmer 2s linear infinite;
            }

            @keyframes shimmer {
                0% {
                    background-position: -200% 0;
                }

                100% {
                    background-position: 200% 0;
                }
            }

            .progress-glow {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.5), transparent);
                animation: glow-move 1.5s ease-in-out infinite;
            }

            @keyframes glow-move {
                0% {
                    transform: translateX(-100%);
                }

                100% {
                    transform: translateX(100%);
                }
            }

            .xp-progress-info {
                display: flex;
                justify-content: space-between;
                font-size: 13px;
                font-weight: 700;
                color: #4a5568;
            }

            @media (max-width: 768px) {
                .xp-header {
                    flex-direction: column;
                    gap: 15px;
                    text-align: center;
                }

                .level-badge {
                    width: 100%;
                    justify-content: center;
                }

                .xp-total {
                    text-align: center;
                }
            }
        </style>

        <div class="stats">
            <div class="stat-card courses">
                <div class="stat-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-content">
                    <h3>My Courses</h3>
                    <p><?php echo htmlspecialchars($course_count); ?></p>
                    <div class="stat-label">Kelas yang diikuti</div>
                </div>
            </div>
            <div class="stat-card assignments">
                <div class="stat-icon">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-content">
                    <h3>Assignments</h3>
                    <p><?php echo htmlspecialchars($assignment_count); ?></p>
                    <div class="stat-label">Total tugas masuk</div>
                </div>
            </div>
            <div class="stat-card submissions">
                <div class="stat-icon">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-content">
                    <h3>Finished</h3>
                    <p><?php echo htmlspecialchars($submitted_count); ?></p>
                    <div class="stat-label">Tugas terselesaikan</div>
                </div>
            </div>
        </div>

        <div class="quick-links">
            <a href="courses.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-university"></i>
                </div>
                <div class="link-info">
                    <h4>Materi & Kelas</h4>
                    <p>Lihat semua kelas Anda</p>
                </div>
            </a>
            <a href="assignments.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-scroll"></i>
                </div>
                <div class="link-info">
                    <h4>Log Tugas</h4>
                    <p>Pekerjaan rumah & Proyek</p>
                </div>
            </a>
            <a href="grades.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="link-info">
                    <h4>Buku Nilai</h4>
                    <p>Hasil pencapaian Anda</p>
                </div>
            </a>
            <a href="shop.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-store"></i>
                </div>
                <div class="link-info">
                    <h4>Border Shop</h4>
                    <p>Beli border dengan XP</p>
                </div>
            </a>
            <a href="leaderboard.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="link-info">
                    <h4>Leaderboard</h4>
                    <p>Lihat ranking siswa</p>
                </div>
            </a>
            <a href="achievements.php" class="link-card">
                <div class="link-icon">
                    <i class="fas fa-award"></i>
                </div>
                <div class="link-info">
                    <h4>Achievements</h4>
                    <p>Koleksi pencapaian kamu</p>
                </div>
            </a>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>