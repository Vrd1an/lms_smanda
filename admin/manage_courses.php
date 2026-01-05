<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    try {
        $course_id = $_POST['course_id'];
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$course_id]);
        $_SESSION['success'] = "Mata pelajaran berhasil dihapus";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus mata pelajaran";
    }
    header("Location: manage_courses.php");
    exit();
}

try {
    // QUERY TIDAK DIUBAH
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

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Mata Pelajaran</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            font-family: Poppins
        }

        body {
            background: #f4f7fb
        }

        .container {
            max-width: 1200px;
            margin: 30px auto
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            gap: 12px;
        }

        .page-header h3 {
            margin: 0;
            font-weight: 700
        }

        .sub-title {
            color: #6c757d;
            font-size: .95rem
        }

        .table thead th {
            background: #f8f9fc;
            font-weight: 600;
        }

        .action-btns {
            display: flex;
            gap: 6px;
        }

        @media(max-width:768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="page-header">
            <div>
                <h3>Kelola Mata Pelajaran</h3>
                <div class="sub-title">Manajemen mata pelajaran dan guru pengampu</div>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-secondary me-2">Kembali</a>
                <a href="add_course.php" class="btn btn-primary">+ Tambah Mata Pelajaran</a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="card p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Deskripsi</th>
                            <th>Pengajar</th>
                            <th width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada mata pelajaran
                                </td>
                            </tr>
                        <?php else:
                            foreach ($courses as $course): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($course['course_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($course['description']) ?></td>
                                    <td><?= htmlspecialchars($course['teacher_name'] ?? '-') ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="view_course.php?id=<?= $course['id'] ?>"
                                                class="btn btn-sm btn-info">Lihat</a>
                                            <a href="edit_course.php?id=<?= $course['id'] ?>"
                                                class="btn btn-sm btn-warning">Edit</a>
                                            <form method="post">
                                                <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                                                <button type="submit" name="delete_course" class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Hapus mata pelajaran ini?')">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>

</html>