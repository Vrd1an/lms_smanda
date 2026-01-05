<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Pastikan hanya siswa yang bisa mengakses
if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Ambil daftar mata pelajaran yang diikuti siswa ini
try {
    $stmt = $pdo->prepare("
        SELECT c.id, c.course_name, c.description, u.full_name AS teacher_name
        FROM enrollments e
        JOIN courses c ON e.course_id = c.id
        JOIN users u ON c.teacher_id = u.id
        WHERE e.student_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$student_id]);
    $courses = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Mata Pelajaran Saya - Student Dashboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        .container {
            max-width: 1200px;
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

        .card-course-premium {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .card-course-premium:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .course-header-banner {
            background: linear-gradient(135deg, var(--primary-blue), #224abe);
            height: 120px;
            padding: 25px;
            color: white;
            position: relative;
        }

        .course-header-banner i.course-bg-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 80px;
            opacity: 0.1;
            transform: rotate(-15deg);
        }

        .course-header-banner h2 {
            font-weight: 700;
            margin: 0;
            font-size: 20px;
            line-height: 1.3;
        }

        .card-body-premium {
            padding: 25px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .teacher-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
        }

        .teacher-info i {
            color: var(--primary-blue);
        }

        .course-description {
            color: #718096;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .btn-premium {
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            width: 100%;
        }

        .btn-premium:hover {
            background: linear-gradient(135deg, #224abe, #1a36a3);
            color: white;
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-book-reader me-2"></i> Mata Pelajaran Saya</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="row">
            <?php if (count($courses) > 0): ?>
                <?php foreach ($courses as $course): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card-course-premium">
                            <div class="course-header-banner">
                                <i class="fas fa-book-open course-bg-icon"></i>
                                <h2><?= htmlspecialchars($course['course_name']) ?></h2>
                            </div>
                            <div class="card-body-premium">
                                <div class="teacher-info">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                    <span><?= htmlspecialchars($course['teacher_name']) ?></span>
                                </div>
                                <p class="course-description">
                                    <?= htmlspecialchars($course['description'] ?: 'Kelas ini belum memiliki deskripsi. Silakan klik tombol di bawah untuk melihat materi dan absensi.') ?>
                                </p>
                                <div class="mt-auto">
                                    <a href="course_detail.php?id=<?= $course['id'] ?>" class="btn-premium">
                                        <i class="fas fa-door-open me-2"></i> Masuk Kelas
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <?php endforeach; ?>
            <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <div class="mb-4" style="font-size: 60px; color: #cbd5e0;">
                                <i class="fas fa-folder-open"></i>
                            </div>
                            <h3 style="font-weight: 800; color: #2d3748;">Belum Ada Mata Pelajaran</h3>
                            <p class="text-muted">Anda tidak terdaftar di kelas manapun saat ini.<br>Hubungi admin atau guru
                                Anda jika ini adalah kesalahan.</p>
                            <a href="dashboard.php" class="btn btn-primary mt-3"
                                style="border-radius: 12px; padding: 12px 30px;">
                                Buka Dashboard
                            </a>
                        </div>
                    </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>