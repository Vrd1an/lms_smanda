    <?php
    require_once '../includes/auth_check.php';
    require_once '../config/database.php';

    if (!isAdmin()) {
        header('Location: ../../login.php');
        exit();
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $course_name = $_POST['course_name'];
            $description = $_POST['description'];
            $teacher_id = $_POST['teacher_id'];
            
            $stmt = $pdo->prepare("INSERT INTO courses (course_name, description, teacher_id) VALUES (?, ?, ?)");
            $stmt->execute([$course_name, $description, $teacher_id]);
            
            $_SESSION['success'] = "Mata pelajaran berhasil ditambahkan";
            header("Location: manage_courses.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menambahkan mata pelajaran: " . $e->getMessage();
            header("Location: add_course.php");
            exit();
        }
    }

    try {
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
        <title>Tambah Mata Pelajaran</title>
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
                    <i class="fas fa-plus-circle me-2"></i> Tambah Mata Pelajaran Baru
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
                            <input type="text" class="form-control" name="course_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="description" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pengajar</label>
                            <select class="form-select" name="teacher_id" required>
                                <option value="">Pilih Pengajar</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= $teacher['id'] ?>"><?= htmlspecialchars($teacher['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <?php require_once '../includes/footer.php'; ?>
    </body>
    </html>