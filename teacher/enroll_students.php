<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/EmailHelper.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$course_id = (int) ($_GET['course'] ?? 0);
$user_id = $_SESSION['user_id'];

/* ================= VALIDASI COURSE ================= */
$stmt = $pdo->prepare("
    SELECT c.id, c.course_name, u.full_name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ? AND c.teacher_id = ?
");
$stmt->execute([$course_id, $user_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

/* ================= HANDLE ENROLL ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int) $_POST['student_id'];

    try {
        $cek = $pdo->prepare("
            SELECT id FROM enrollments 
            WHERE course_id = ? AND student_id = ?
        ");
        $cek->execute([$course_id, $student_id]);

        if ($cek->fetch()) {
            $_SESSION['error'] = "Siswa sudah terdaftar di mata pelajaran ini.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO enrollments (course_id, student_id)
                VALUES (?, ?)
            ");
            $stmt->execute([$course_id, $student_id]);

            // AMBIL DATA SISWA UNTUK NOTIFIKASI
            $stmtSiswa = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
            $stmtSiswa->execute([$student_id]);
            $studentData = $stmtSiswa->fetch();

            if ($studentData && !empty($studentData['email'])) {
                $loginLink = 'http://localhost/lms/login.php';
                EmailHelper::sendEnrollmentNotification(
                    $studentData['email'],
                    $studentData['full_name'],
                    $course['course_name'],
                    $course['teacher_name'],
                    $loginLink,
                    $student_id,
                    $course_id
                );
            }

            $_SESSION['success'] = "Siswa berhasil ditambahkan ke mata pelajaran.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menambahkan siswa.";
    }

    header("Location: enroll_students.php?course=$course_id");
    exit();
}

/* ================= DATA SISWA BELUM TERDAFTAR ================= */
$students = $pdo->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        s.nis,
        s.class
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.role = 'student'
    AND u.id NOT IN (
        SELECT student_id 
        FROM enrollments 
        WHERE course_id = ?
    )
    ORDER BY s.class, u.full_name
");
$students->execute([$course_id]);
$students = $students->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Enroll Siswa</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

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

        .dashboard {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 25px 35px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .dashboard-header h1 {
            color: var(--primary-blue);
            font-size: 1.8rem;
            margin-bottom: 0;
        }

        .card-custom {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .student-item {
            background: white;
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 15px 20px;
            transition: all 0.3s;
        }

        .student-item:hover {
            border-color: var(--primary-blue);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .dashboard-header h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard py-4">
        <!-- Header -->
        <div class="dashboard-header">
            <h1><i class="fas fa-user-plus me-2"></i> Tambah Siswa ke Kelas</h1>
            <a href="course_detail.php?id=<?= $course_id ?>#students" class="btn btn-outline-primary"
                style="border-radius: 12px; font-weight: 700;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm" style="border-radius: 15px;">
                <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 15px;">
                <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="card-custom">
            <h5 class="mb-4" style="color: #2d3748; font-weight: 800;">
                <i class="fas fa-users me-2 text-primary"></i>
                Daftar Siswa Tersedia
            </h5>
            <?php if (empty($students)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-users-slash fa-4x mb-3" style="opacity: 0.2;"></i>
                    <h4 class="fw-bold">Tidak Ada Siswa Tersedia</h4>
                    <p>Semua siswa sudah terdaftar di mata pelajaran ini.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($students as $s): ?>
                        <div class="col-md-6">
                            <div class="student-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($s['full_name']) ?></h6>
                                    <div class="text-muted small">
                                        <i class="fas fa-id-card me-1"></i> <?= htmlspecialchars($s['nis']) ?> •
                                        <span class="badge bg-primary-subtle text-primary fw-bold"
                                            style="border-radius: 6px;">Kelas <?= htmlspecialchars($s['class']) ?></span>
                                    </div>
                                </div>
                                <form method="post">
                                    <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                    <button type="submit" name="enroll_student" class="btn btn-primary btn-sm"
                                        style="border-radius: 8px; font-weight: 700;">
                                        <i class="fas fa-plus me-1"></i> TAMBAHKAN SISWA
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>