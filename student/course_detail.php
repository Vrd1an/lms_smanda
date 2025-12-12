<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Pastikan hanya siswa yang bisa mengakses
if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$student_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header('Location: student_courses.php');
    exit();
}

$course_id = $_GET['id'];

try {
    // Cek apakah siswa terdaftar
    $check = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
    $check->execute([$student_id, $course_id]);

    if ($check->rowCount() === 0) {
        $_SESSION['error'] = "Anda tidak terdaftar di mata pelajaran ini.";
        header('Location: student_courses.php');
        exit();
    }

    // Ambil detail kursus
    $stmt = $pdo->prepare("
        SELECT c.course_name, c.description, u.full_name AS teacher_name
        FROM courses c
        JOIN users u ON c.teacher_id = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();

    if (!$course) {
        $_SESSION['error'] = "Mata pelajaran tidak ditemukan.";
        header('Location: student_courses.php');
        exit();
    }

    // Ambil semua materi
    $materials = $pdo->prepare("
        SELECT title, description, file_path, created_at
        FROM materials
        WHERE course_id = ?
        ORDER BY created_at DESC
    ");
    $materials->execute([$course_id]);
    $materialList = $materials->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Materi - <?= htmlspecialchars($course['course_name']) ?></title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container-fluid {
            max-width: 1000px;
            margin: auto;
        }

        .page-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .course-meta {
            color: #7a8ba9;
        }

        .material-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .material-title {
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }

        .material-date {
            font-size: 0.9rem;
            color: #999;
            margin-bottom: 1rem;
        }

        .btn-back {
            margin-top: 2rem;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .btn-download {
            margin-top: 1rem;
        }

        .material-description {
            color: #5c6c7f;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <h1 class="page-title mb-2"><?= htmlspecialchars($course['course_name']) ?></h1>
        <p class="course-meta mb-4">Pengajar: <strong><?= htmlspecialchars($course['teacher_name']) ?></strong></p>
        <p class="mb-4 text-muted"><?= htmlspecialchars($course['description'] ?: 'Tidak ada deskripsi untuk kursus ini.') ?></p>

        <hr>
        <h4 class="mb-3">Daftar Materi</h4>

        <?php if (count($materialList) > 0): ?>
            <?php foreach ($materialList as $material): ?>
                <div class="material-card">
                    <div class="material-title"><?= htmlspecialchars($material['title']) ?></div>
                    <div class="material-date">
                        <i class="fas fa-clock me-1"></i> <?= date('d M Y, H:i', strtotime($material['created_at'])) ?>
                    </div>
                    <div class="material-description">
                        <?= nl2br(htmlspecialchars($material['description'] ?: 'Tidak ada deskripsi.')) ?>
                    </div>
                    <?php if (!empty($material['file_path'])): ?>
                        <a href="<?= htmlspecialchars($material['file_path']) ?>" target="_blank" class="btn btn-outline-primary btn-download">
                            <i class="fas fa-file-download me-1"></i> Lihat/Unduh File
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-file-alt fa-3x mb-3 text-secondary"></i>
                <h5>Belum ada materi</h5>
                <p class="text-muted">Pengajar belum mengunggah materi apapun untuk mata pelajaran ini.</p>
            </div>
        <?php endif; ?>

        <a href="student_courses.php" class="btn btn-outline-primary btn-back">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Mata Pelajaran
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
