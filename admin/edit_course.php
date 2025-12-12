<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Get course ID from URL
$course_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$course_id) {
    $_SESSION['error'] = "ID mata pelajaran tidak valid";
    header("Location: manage_courses.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $course_name = $_POST['course_name'];
        $description = $_POST['description'];
        $teacher_id = $_POST['teacher_id'];
        
        $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, description = ?, teacher_id = ? WHERE id = ?");
        $stmt->execute([$course_name, $description, $teacher_id, $course_id]);
        
        $_SESSION['success'] = "Mata pelajaran berhasil diperbarui";
        header("Location: manage_courses.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal memperbarui mata pelajaran: " . $e->getMessage();
        header("Location: edit_course.php?id=$course_id");
        exit();
    }
}

try {
    // Get course details
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        $_SESSION['error'] = "Mata pelajaran tidak ditemukan";
        header("Location: manage_courses.php");
        exit();
    }

    // Get all teachers for dropdown
    $teachers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'teacher'")->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mata Pelajaran</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e73df;
        }
        .card {
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="page-header mb-4">
            <a href="manage_courses.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-edit me-2"></i> Edit Mata Pelajaran
            </h1>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nama Mata Pelajaran</label>
                        <input type="text" class="form-control" name="course_name" 
                               value="<?= htmlspecialchars($course['course_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3" required><?= 
                            htmlspecialchars($course['description']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pengajar</label>
                        <select class="form-select" name="teacher_id" required>
                            <option value="">Pilih Pengajar</option>
                            <?php foreach ($teachers as $teacher): ?>
                                <option value="<?= $teacher['id'] ?>" 
                                    <?= ($teacher['id'] == $course['teacher_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($teacher['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>