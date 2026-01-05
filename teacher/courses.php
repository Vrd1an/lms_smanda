<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Pastikan hanya guru yang bisa mengakses
if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_course'])) {
        try {
            $course_id = $_POST['course_id'];
            $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$course_id, $teacher_id]);
            $_SESSION['success'] = "Mata pelajaran berhasil dihapus";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus mata pelajaran: " . $e->getMessage();
        }
        header("Location: my_courses.php");
        exit();
    }
}

// Ambil data kursus yang diajar oleh guru ini
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.course_name, c.description, COUNT(e.id) as student_count 
        FROM courses c
        LEFT JOIN enrollments e ON c.id = e.course_id
        WHERE c.teacher_id = ?
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    $courses = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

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

    .container-premium {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 20px;
    }

    /* ===== HEADER ===== */
    .dashboard-header {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        padding: 30px 40px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        margin-bottom: 35px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .dashboard-header h1 {
        font-size: 24px;
        font-weight: 800;
        margin: 0;
        color: #2d3748;
    }

    .dashboard-header h1 i {
        color: var(--primary-blue);
    }

    /* ===== GRID & CARDS ===== */
    .course-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
        gap: 25px;
    }

    .premium-course-card {
        background: white;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        border: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
    }

    .premium-course-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
    }

    .course-banner {
        background: linear-gradient(135deg, var(--primary-blue), #1e3cba);
        padding: 35px 30px;
        color: white;
        position: relative;
    }

    .course-banner h3 {
        font-size: 20px;
        font-weight: 800;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .course-meta {
        margin-top: 15px;
        display: flex;
        gap: 12px;
    }

    .meta-tag {
        background: rgba(255, 255, 255, 0.2);
        padding: 4px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .card-body-content {
        padding: 25px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .course-description {
        color: #64748b;
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 25px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .btn-premium-action {
        width: 100%;
        padding: 12px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.2s ease;
        margin-bottom: 10px;
        text-decoration: none;
    }

    .btn-indigo {
        background: #e0e7ff;
        color: var(--primary-blue);
        border: 1px solid #c7d2fe;
    }

    .btn-indigo:hover {
        background: var(--primary-blue);
        color: white;
    }

    .btn-danger-soft {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }

    .btn-danger-soft:hover {
        background: #dc2626;
        color: white;
    }

    .empty-state-card {
        background: rgba(255, 255, 255, 0.9);
        border-radius: 20px;
        padding: 80px 40px;
        text-align: center;
        color: #4a5568;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            gap: 20px;
            text-align: center;
            padding: 25px;
        }
    }
</style>

<div class="container-premium">
    <!-- Header -->
    <div class="dashboard-header">
        <h1><i class="fas fa-layer-group me-2"></i> Daftar Mata Pelajaran</h1>
        <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4"
            style="border-radius: 15px; background: #dcfce7; color: #166534;">
            <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'];
            unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4"
            style="border-radius: 15px; background: #fee2e2; color: #991b1b;">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= $_SESSION['error'];
            unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="course-grid">
        <?php if (count($courses) > 0): ?>
            <?php foreach ($courses as $course): ?>
                <div class="premium-course-card">
                    <div class="course-banner">
                        <h3><?= htmlspecialchars($course['course_name']) ?></h3>
                        <div class="course-meta">
                            <div class="meta-tag">
                                <i class="fas fa-users"></i>
                                <?= $course['student_count'] ?> Siswa
                            </div>
                        </div>
                    </div>
                    <div class="card-body-content">
                        <p class="course-description">
                            <?= htmlspecialchars($course['description'] ?: 'Tidak ada deskripsi untuk mata pelajaran ini.') ?>
                        </p>

                        <div class="mt-auto">
                            <a href="course_detail.php?id=<?= $course['id'] ?>" class="btn-premium-action btn-indigo">
                                <i class="fas fa-eye"></i> Lihat Detail
                            </a>
                            <a href="enroll_students.php?course=<?= $course['id'] ?>" class="btn-premium-action"
                                style="background: #ecfeff; color: #0891b2; border: 1px solid #cffafe;">
                                <i class="fas fa-user-plus"></i> Tambah Siswa
                            </a>
                            <form method="POST"
                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata pelajaran ini?');">
                                <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                <button type="submit" name="delete_course"
                                    class="btn-premium-action btn-danger-soft border-0 w-100">
                                    <i class="fas fa-trash-alt"></i> Hapus Mata Pelajaran
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="empty-state-card">
                    <i class="fas fa-book-open fa-4x mb-4" style="opacity: 0.2;"></i>
                    <h3>Belum ada mata pelajaran</h3>
                    <p>Anda belum memiliki daftar mata pelajaran yang diajar.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>