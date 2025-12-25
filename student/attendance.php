<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$user_id = $_SESSION['user_id'];

/* ===== AMBIL ABSENSI AKTIF ===== */
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        c.course_name
    FROM attendances a
    JOIN courses c ON c.id = a.course_id
    JOIN enrollments e ON e.course_id = c.id
    WHERE e.student_id = ?
      AND a.is_open = 1
      AND a.attendance_date = CURDATE()
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== HANDLE ABSEN ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance_id = (int) $_POST['attendance_id'];

    $stmt = $pdo->prepare("
        SELECT id FROM attendance_records
        WHERE attendance_id = ? AND student_id = ?
    ");
    $stmt->execute([$attendance_id, $user_id]);

    if ($stmt->fetch()) {
        $_SESSION['error'] = "Kamu sudah melakukan absensi.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO attendance_records
            (attendance_id, student_id, status)
            VALUES (?, ?, 'present')
        ");
        $stmt->execute([$attendance_id, $user_id]);
        $_SESSION['success'] = "Absensi berhasil!";
    }

    header("Location: attendance.php");
    exit();
}

require_once '../includes/header.php';
?>

<style>
    .attendance-box {
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .1);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        transition: .3s;
    }

    .attendance-box:hover {
        transform: translateY(-6px);
    }

    .attendance-badge {
        background: linear-gradient(135deg, var(--success), #0f9e6a);
        color: white;
        padding: .4rem .8rem;
        border-radius: 999px;
        font-size: .8rem;
    }
</style>

<div class="container py-4">
    <h3 class="mb-4">
        <i class="fas fa-calendar-check me-2 text-success"></i>
        Absensi Hari Ini
    </h3>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'];
        unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'];
        unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <?php if ($attendances): ?>
        <?php foreach ($attendances as $a): ?>
            <div class="attendance-box">
                <h5><?= htmlspecialchars($a['course_name']) ?></h5>
                <p class="mb-2 text-muted">
                    Pertemuan <?= $a['meeting_number'] ?> •
                    <?= date('d M Y', strtotime($a['attendance_date'])) ?>
                </p>

                <form method="POST">
                    <input type="hidden" name="attendance_id" value="<?= $a['id'] ?>">
                    <button class="btn btn-success btn-lg w-100">
                        <i class="fas fa-check-circle me-2"></i> HADIR
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">
            Tidak ada absensi aktif hari ini.
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>