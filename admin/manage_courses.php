<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$_POST['course_id']]);
        $_SESSION['success'] = "Mata pelajaran berhasil dihapus";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus mata pelajaran";
    }
    header("Location: manage_courses.php");
    exit();
}

try {
    $stmt = $pdo->query("
        SELECT c.id, c.course_name, c.description, u.full_name as teacher_name 
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE u.role = 'teacher' OR c.teacher_id IS NULL
    ");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error");
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kelola Mata Pelajaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-title {
            color: white;
            font-size: 42px;
            font-weight: 900;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .premium-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .table thead th {
            background: #f8f9fc;
            color: #2d3748;
            font-weight: 700;
        }

        .table tbody tr:hover {
            background: #f8f9fc;
            transform: scale(1.01);
        }
    </style>
</head>

<body>
    <div class="admin-container">
        <div class="page-header">
            <h1 class="page-title">Kelola Mata Pelajaran</h1>
            <div class="mb-3">
                <a href="add_course.php" class="btn btn-success me-2">
                    <i class="fas fa-plus me-2"></i>Tambah Pelajaran
                </a>
                <a href="dashboard.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="premium-card">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Mata Pelajaran</th>
                        <th>Deskripsi</th>
                        <th>Pengajar</th>
                        <th width="200">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Belum ada mata pelajaran</td>
                        </tr>
                    <?php else:
                        foreach ($courses as $course): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($course['course_name']) ?></strong></td>
                                <td><?= htmlspecialchars($course['description']) ?></td>
                                <td><?= htmlspecialchars($course['teacher_name'] ?? '-') ?></td>
                                <td>
                                    <a href="view_course.php?id=<?= $course['id'] ?>" class="btn btn-sm btn-info">Lihat</a>
                                    <a href="edit_course.php?id=<?= $course['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                        <button type="submit" name="delete_course" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Hapus?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>