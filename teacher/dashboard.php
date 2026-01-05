<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: /login.php');
    exit();
}

// Get counts for teacher dashboard
$teacher_id = $_SESSION['user_id'];

// Check email for notification
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$teacher_id]);
$user_email = $stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM courses WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$course_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) as total FROM enrollments 
                      WHERE course_id IN (SELECT id FROM courses WHERE teacher_id = ?)");
$stmt->execute([$teacher_id]);
$student_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM assignments 
                      WHERE course_id IN (SELECT id FROM courses WHERE teacher_id = ?)");
$stmt->execute([$teacher_id]);
$assignment_count = $stmt->fetch()['total'];

require_once '../includes/header.php';
?>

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
    }

    /* Use exact student classes for consistency */
    .dashboard {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 20px;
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
        font-weight: 500;
    }

    /* ===== STATS ===== */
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

    .card-courses .stat-icon {
        background: #e0e7ff;
        color: #4e73df;
    }

    .card-students .stat-icon {
        background: #dcfce7;
        color: #1cc88a;
    }

    .card-assignments .stat-icon {
        background: #fef3c7;
        color: #f6c23e;
    }

    .stat-detail h3 {
        color: #718096;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 5px;
    }

    .stat-detail .stat-number {
        font-size: 32px;
        font-weight: 800;
        color: #2d3748;
        margin: 0;
        line-height: 1;
    }

    .stat-detail .stat-desc {
        font-size: 13px;
        color: #a0aec0;
        margin-top: 5px;
    }

    /* ===== ACTIONS ===== */
    .teacher-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
    }

    .action-card {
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

    .action-card:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: translateX(10px);
        color: white;
    }

    .action-icon {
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

    .action-text h4 {
        margin: 0;
        font-weight: 700;
        font-size: 18px;
    }

    .action-text p {
        margin: 0;
        font-size: 14px;
        opacity: 0.8;
    }

    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            text-align: center;
            padding: 30px 20px;
            gap: 20px;
        }

        .user-welcome {
            text-align: center;
            border-top: 1px solid var(--border-color);
            padding-top: 20px;
            width: 100%;
        }
    }
</style>

<div class="dashboard">
    <div class="dashboard-header">
        <div class="header-title-area">
            <h2><i class="fas fa-chalkboard-teacher"></i> Dashboard Guru</h2>
        </div>
        <div class="user-welcome">
            <h4>Halo, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h4>
            <p>Siap untuk mengajar hari ini?</p>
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
                    <p>Email belum terdaftar di akun ini. Tambahkan email sekarang untuk menerima notifikasi materi dan tugas
                        penting secara real-time.</p>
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

    <div class="stats">
        <div class="stat-card card-courses">
            <div class="stat-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-detail">
                <h3>Mata Pelajaran</h3>
                <p class="stat-number"><?= $course_count ?></p>
                <div class="stat-desc">Mata Pelajaran Aktif</div>
            </div>
        </div>
        <div class="stat-card card-students">
            <div class="stat-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-detail">
                <h3>Total Siswa</h3>
                <p class="stat-number"><?= $student_count ?></p>
                <div class="stat-desc">Siswa Terdaftar</div>
            </div>
        </div>
        <div class="stat-card card-assignments">
            <div class="stat-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stat-detail">
                <h3>Total Tugas</h3>
                <p class="stat-number"><?= $assignment_count ?></p>
                <div class="stat-desc">Tugas Aktif</div>
            </div>
        </div>
    </div>

    <h3 class="mb-4 text-white fw-bold">Aksi Cepat</h3>
    <div class="teacher-actions">
        <a href="courses.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="action-text">
                <h4>Kelola Pelajaran</h4>
                <p>Lihat dan atur materi pembelajaran</p>
            </div>
        </a>

        <a href="assignment_submissions.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-award"></i>
            </div>
            <div class="action-text">
                <h4>Pusat Penilaian</h4>
                <p>Koreksi dan beri nilai tugas siswa</p>
            </div>
        </a>

        <a href="profile.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-user-cog"></i>
            </div>
            <div class="action-text">
                <h4>Pengaturan Profil</h4>
                <p>Perbarui informasi akun Anda</p>
            </div>
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>