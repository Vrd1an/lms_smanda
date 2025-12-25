<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$course_id = (int)($_GET['course'] ?? 0);
$user_id   = $_SESSION['user_id'];

/* ================= VALIDASI COURSE ================= */
$stmt = $pdo->prepare("
    SELECT c.id, c.course_name
    FROM courses c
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
    $student_id = (int)$_POST['student_id'];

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
:root{
    --primary:#4e73df;
    --bg:#f4f7fb;
    --card:#ffffff;
    --muted:#6c757d;
}
*{font-family:Inter,system-ui,Segoe UI,Roboto}
body{background:var(--bg)}
.container{max-width:1000px;margin:30px auto}
.card{
    background:var(--card);
    border-radius:14px;
    box-shadow:0 6px 22px rgba(38,50,80,.08);
    border:1px solid rgba(0,0,0,.03)
}
.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px
}
.student-item{
    padding:14px;
    border-radius:12px;
    border:1px solid #e5e9f2;
    transition:.2s
}
.student-item:hover{
    background:#f8fafc;
    box-shadow:0 4px 12px rgba(0,0,0,.06)
}
.badge-class{background:#198754}
</style>
</head>

<body>
<div class="container">

<div class="page-header">
    <div>
        <h3 class="mb-0">
            <i class="fas fa-user-plus me-2 text-primary"></i>
            Enroll Siswa
        </h3>
        <div class="text-muted">
            Mata Pelajaran: <strong><?= htmlspecialchars($course['course_name']) ?></strong>
        </div>
    </div>
    <a href="course_detail.php?id=<?= $course_id ?>" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<?php if (!empty($_SESSION['success'])): ?>
<div class="alert alert-success">
<?= $_SESSION['success']; unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-danger">
<?= $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<div class="card p-4">
<?php if (empty($students)): ?>
<div class="text-center py-4 text-muted">
    <i class="fas fa-users-slash fa-3x mb-3"></i>
    <p>Semua siswa sudah terdaftar di mata pelajaran ini.</p>
</div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($students as $s): ?>
<div class="col-md-6">
    <div class="student-item d-flex justify-content-between align-items-center">
        <div>
            <strong><?= htmlspecialchars($s['full_name']) ?></strong><br>
            <small class="text-muted">
                NIS: <?= htmlspecialchars($s['nis']) ?> • 
                <span class="badge badge-class">Kelas <?= htmlspecialchars($s['class']) ?></span>
            </small>
        </div>
        <form method="post">
            <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
            <button class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah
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
