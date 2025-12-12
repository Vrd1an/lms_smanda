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
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* (Style tetap sama seperti halaman guru) */
        :root {
            --primary: #4e73df;
            --secondary: #858796;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container-fluid {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e0e6ed;
        }
        
        .page-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .page-title i {
            color: var(--primary);
        }
        
        .card-course {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .card-course:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }
        
        .course-header {
            background: linear-gradient(135deg, var(--primary) 0%, #3a56d0 100%);
            color: white;
            padding: 1.5rem;
            position: relative;
        }
        
        .course-header h5 {
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.25rem;
        }
        
        .course-stats {
            display: flex;
            gap: 1rem;
            margin-top: 0.75rem;
            font-size: 0.9rem;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .card-body {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
        }
        
        .course-description {
            color: #5c6c7f;
            margin-bottom: 1.5rem;
            flex-grow: 1;
            line-height: 1.6;
        }
        
        .btn-action {
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
        }
        
        .btn-detail {
            width: 100%;
            justify-content: center;
            padding: 0.75rem;
            font-size: 1rem;
        }
        
        .btn-group {
            display: flex;
            gap: 0.5rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin: 2rem 0;
        }
        
        .empty-state-icon {
            font-size: 3.5rem;
            color: var(--secondary);
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.75rem;
        }
        
        .empty-state p {
            color: #7a8ba9;
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .alert {
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .btn-add-course {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
        }
        /* Kamu bisa copas CSS dari halaman sebelumnya */
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-book-reader me-2"></i> Mata Pelajaran Saya
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        <div class="row">
            <?php if (count($courses) > 0): ?>
                <?php foreach ($courses as $course): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card card-course">
                            <div class="course-header">
                                <h5><?= htmlspecialchars($course['course_name']) ?></h5>
                                <div class="course-stats">
                                    <span class="stat-item">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                        <?= htmlspecialchars($course['teacher_name']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="course-description">
                                    <?= htmlspecialchars($course['description'] ?: 'Tidak ada deskripsi') ?>
                                </p>
                                <div class="mt-auto">
                                    <a href="course_detail.php?id=<?= $course['id'] ?>" class="btn btn-primary btn-action btn-detail">
                                        <i class="fas fa-eye me-2"></i> Lihat Materi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <h3>Belum Ada Mata Pelajaran</h3>
                        <p class="text-muted">Anda belum tergabung ke mata pelajaran manapun. Silakan minta guru untuk menambahkan Anda atau lakukan pendaftaran mandiri jika tersedia.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
