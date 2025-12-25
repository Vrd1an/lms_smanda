<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$student_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header('Location: student_courses.php');
    exit();
}

$course_id = (int) $_GET['id'];

/* ================= VALIDASI KURSUS ================= */
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        u.full_name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

/* ================= CEK SISWA TERDAFTAR ================= */
$stmt = $pdo->prepare("
    SELECT 1 FROM enrollments 
    WHERE course_id = ? AND student_id = ?
");
$stmt->execute([$course_id, $student_id]);

if (!$stmt->fetch()) {
    $_SESSION['error'] = "Anda tidak terdaftar pada mata pelajaran ini.";
    header("Location: student_courses.php");
    exit();
}

/* ================= HANDLE ABSEN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance_id'])) {

    $attendance_id = (int) $_POST['attendance_id'];

    // cek sudah absen atau belum
    $stmt = $pdo->prepare("
        SELECT id FROM attendance_records
        WHERE attendance_id = ? AND student_id = ?
    ");
    $stmt->execute([$attendance_id, $student_id]);

    if ($stmt->fetch()) {
        $_SESSION['error'] = "Kamu sudah melakukan absensi.";
    } else {

        $stmt = $pdo->prepare("
            INSERT INTO attendance_records(attendance_id, student_id, status)
            VALUES (?, ?, 'present')
        ");
        $stmt->execute([$attendance_id, $student_id]);

        $_SESSION['success'] = "Absensi berhasil direkam.";
    }

    header("Location: course_detail_student.php?id=$course_id");
    exit();
}

/* ================= AMBIL SEMUA PERTEMUAN ================= */
$stmt = $pdo->prepare("
    SELECT *
    FROM course_meetings
    WHERE course_id = ?
    ORDER BY meeting_number ASC
");
$stmt->execute([$course_id]);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= JOIN SEMUA DATA TIAP PERTEMUAN ================= */
foreach ($meetings as &$m) {

    // materi
    $stmt = $pdo->prepare("
        SELECT * FROM materials
        WHERE course_id = ? AND meeting_number = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['materials'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // tugas
    $stmt = $pdo->prepare("
        SELECT * FROM assignments
        WHERE course_id = ? AND meeting_number = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['assignments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // absensi aktif hari ini
    $stmt = $pdo->prepare("
        SELECT *
        FROM attendances
        WHERE course_id = ?
          AND meeting_number = ?
          AND attendance_date = CURDATE()
          AND is_open = 1
        LIMIT 1
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['attendance'] = $stmt->fetch(PDO::FETCH_ASSOC);

    // cek apakah siswa sudah absen
    if ($m['attendance']) {
        $stmt = $pdo->prepare("
            SELECT id FROM attendance_records
            WHERE attendance_id = ? AND student_id = ?
        ");
        $stmt->execute([$m['attendance']['id'], $student_id]);
        $m['already_present'] = $stmt->fetch() ? true : false;
    } else {
        $m['already_present'] = false;
    }
}
unset($m);

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($course['course_name']) ?> - Detail Kursus</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body {
            background: #f5f7fa
        }

        .course-header {
            background: linear-gradient(135deg, #4e73df, #1e3cba);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px
        }

        .meeting-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .08);
            margin-bottom: 15px;
            border: 1px solid #e6ecff
        }

        .file-item {
            padding: 12px 18px;
            border-bottom: 1px solid #eee
        }
    </style>
</head>

<body>
    <div class="container py-4">

        <div class="course-header">
            <div class="d-flex justify-content-between">
                <div>
                    <h3 class="mb-1"><?= htmlspecialchars($course['course_name']) ?></h3>
                    <small>Guru: <strong><?= htmlspecialchars($course['teacher_name']) ?></strong></small>
                </div>
                <a href="courses.php" class="btn btn-light"><i class="fa fa-arrow-left me-1"></i>Kembali</a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success'];
            unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['error'];
            unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <?php if (count($meetings) > 0): ?>
            <?php foreach ($meetings as $m): ?>

                <div class="meeting-card p-3">

                    <h5>
                        Pertemuan <?= $m['meeting_number'] ?> :
                        <?= htmlspecialchars($m['title']) ?>
                    </h5>
                    <p class="text-muted"><?= nl2br(htmlspecialchars($m['description'] ?? '')) ?></p>

                    <!-- ================== ABSENSI ================== -->
                    <?php if ($m['attendance']): ?>
                        <div class="alert <?= $m['already_present'] ? 'alert-success' : 'alert-primary' ?>">
                            <i class="fa fa-calendar-check"></i>
                            Absensi hari ini —
                            <strong><?= date('d M Y', strtotime($m['attendance']['attendance_date'])) ?></strong><br>

                            <?php if ($m['already_present']): ?>
                                Kamu sudah absen ✔
                            <?php else: ?>
                                <form method="POST" class="mt-2">
                                    <input type="hidden" name="attendance_id" value="<?= $m['attendance']['id'] ?>">
                                    <button class="btn btn-success btn-sm">
                                        <i class="fa fa-check-circle me-1"></i> Klik untuk Absen
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- ================== MATERI ================== -->
                    <h6><i class="fa fa-file-alt me-1 text-info"></i> Materi</h6>

                    <?php if (count($m['materials']) > 0): ?>
                        <?php foreach ($m['materials'] as $mat): ?>
                            <div class="file-item">
                                <strong><?= htmlspecialchars($mat['title']) ?></strong><br>
                                <small class="text-muted"><?= date('d M Y H:i', strtotime($mat['created_at'])) ?></small><br>
                                <a class="btn btn-outline-primary btn-sm mt-1" target="_blank"
                                    href="<?= htmlspecialchars($mat['file_path']) ?>">
                                    Unduh / Lihat
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted ms-2">Tidak ada materi.</p>
                    <?php endif; ?>

                    <!-- ================== TUGAS ================== -->
                    <h6 class="mt-3"><i class="fa fa-tasks me-1 text-warning"></i> Tugas</h6>

                    <?php if (count($m['assignments']) > 0): ?>
                        <?php foreach ($m['assignments'] as $asg): ?>
                            <div class="file-item">
                                <strong><?= htmlspecialchars($asg['title']) ?></strong><br>
                                <?php if ($asg['due_date']): ?>
                                    <small class="text-danger">Batas: <?= date('d M Y H:i', strtotime($asg['due_date'])) ?></small><br>
                                <?php endif; ?>

                                <a href="assignment_detail.php?id=<?= $asg['id'] ?>" class="btn btn-primary btn-sm mt-1">
                                    Kerjakan Tugas
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted ms-2">Tidak ada tugas.</p>
                    <?php endif; ?>

                </div>

            <?php endforeach; ?>
        <?php else: ?>

            <div class="alert alert-info">
                Belum ada pertemuan dibuat guru.
            </div>

        <?php endif; ?>

        <?php require_once '../includes/footer.php'; ?>
    </div>
</body>

</html>