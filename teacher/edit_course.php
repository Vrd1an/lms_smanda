<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$course_id = (int) ($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Fetch course details
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $user_id]);
$course = $stmt->fetch();

if (!$course) {
    die("Kelas tidak ditemukan atau Anda tidak memiliki akses.");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_name = trim($_POST['course_name']);
    $description = trim($_POST['description']);

    if (!empty($course_name)) {
        try {
            $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, description = ? WHERE id = ?");
            $stmt->execute([$course_name, $description, $course_id]);
            $_SESSION['success'] = "Informasi kelas berhasil diperbarui.";
            header("Location: course_detail.php?id=$course_id");
            exit();
        } catch (PDOException $e) {
            $error = "Gagal memperbarui kelas: " . $e->getMessage();
        }
    } else {
        $error = "Nama mata pelajaran wajib diisi.";
    }
}

require_once '../includes/header.php';
?>

<style>
    /* Reuse premium styles */
    .dashboard {
        max-width: 800px;
        /* Smaller width for form */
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

    .card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        padding: 30px;
        border: 1px solid #e3e6f0;
    }

    .form-label {
        font-weight: 700;
        color: #4a5568;
        margin-bottom: 8px;
    }

    .form-control {
        border-radius: 10px;
        padding: 12px 15px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #4e73df;
        box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    }

    .btn-premium {
        border-radius: 12px;
        padding: 12px 24px;
        font-weight: 700;
        transition: all 0.3s ease;
    }

    .btn-primary-premium {
        background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
        color: white;
        border: none;
    }

    .btn-primary-premium:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(78, 115, 223, 0.3);
        color: white;
    }

    .btn-secondary-premium {
        background: #f1f5f9;
        color: #64748b;
        border: none;
    }

    .btn-secondary-premium:hover {
        background: #e2e8f0;
        color: #475569;
    }
</style>

<div class="dashboard">
    <div class="dashboard-header">
        <div>
            <h2 style="margin:0; font-weight:800; color:#2d3748;"><i class="fas fa-edit me-2"
                    style="color:#4e73df;"></i> Edit Kelas</h2>
            <p style="margin:5px 0 0; color:#718096;">Perbarui informasi mata pelajaran</p>
        </div>
        <a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-secondary-premium btn-premium">
            <i class="fas fa-arrow-left me-2"></i> Kembali
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger rounded-3 mb-4 shadow-sm border-0">
            <i class="fas fa-exclamation-circle me-2"></i> <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST">
            <div class="mb-4">
                <label class="form-label">Nama Mata Pelajaran</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 rounded-start-3"><i
                            class="fas fa-book text-primary"></i></span>
                    <input type="text" class="form-control border-start-0 rounded-end-3 ps-0" name="course_name"
                        value="<?= htmlspecialchars($course['course_name']) ?>" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" name="description" rows="5"
                    placeholder="Jelaskan tentang mata pelajaran ini..."><?= htmlspecialchars($course['description']) ?></textarea>
            </div>

            <div class="d-flex justify-content-end gap-3">
                <a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-secondary-premium btn-premium">Batal</a>
                <button type="submit" class="btn btn-primary-premium btn-premium">
                    <i class="fas fa-save me-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>