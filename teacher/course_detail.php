<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$course_id = (int)($_GET['id'] ?? 0);
$user_id   = $_SESSION['user_id'];
$is_teacher = isTeacher();

/* ================= VALIDASI COURSE ================= */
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

/* ================= POST HANDLER ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* === HAPUS SISWA DARI COURSE (GURU) === */
    if ($is_teacher && isset($_POST['remove_student'])) {
        $student_id = (int)$_POST['student_id'];

        try {
            $stmt = $pdo->prepare("
                SELECT u.full_name
                FROM enrollments e
                JOIN users u ON u.id = e.student_id
                WHERE e.course_id = ? AND e.student_id = ?
            ");
            $stmt->execute([$course_id, $student_id]);
            $student = $stmt->fetch();

            if ($student) {
                $del = $pdo->prepare("
                    DELETE FROM enrollments 
                    WHERE course_id = ? AND student_id = ?
                ");
                $del->execute([$course_id, $student_id]);

                $_SESSION['success'] = "Siswa {$student['full_name']} berhasil dikeluarkan dari kelas.";
            } else {
                $_SESSION['error'] = "Siswa tidak ditemukan.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus siswa.";
        }

        header("Location: course_detail.php?id=$course_id#students");
        exit();
    }

    /* === TAMBAH PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['create_meeting'])) {
        $meeting_number = (int)$_POST['meeting_number'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO course_meetings
                (course_id, meeting_number, title, description)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$course_id, $meeting_number, $title, $description]);

            $_SESSION['success'] = "Pertemuan berhasil dibuat.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal membuat pertemuan.";
        }

        header("Location: course_detail.php?id=$course_id#manage");
        exit();
    }

    /* === EDIT PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['edit_meeting'])) {
        $meeting_id = (int)$_POST['meeting_id'];
        $meeting_number = (int)$_POST['meeting_number'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);

        try {
            $pdo->beginTransaction();

            // Ambil meeting_number lama
            $stmt = $pdo->prepare("
                SELECT meeting_number FROM course_meetings 
                WHERE id = ? AND course_id = ?
            ");
            $stmt->execute([$meeting_id, $course_id]);
            $oldMeeting = $stmt->fetch();

            if (!$oldMeeting) {
                throw new Exception("Pertemuan tidak ditemukan");
            }

            $old_number = $oldMeeting['meeting_number'];

            // Update course_meetings
            $stmt = $pdo->prepare("
                UPDATE course_meetings 
                SET meeting_number = ?, title = ?, description = ?
                WHERE id = ? AND course_id = ?
            ");
            $stmt->execute([$meeting_number, $title, $description, $meeting_id, $course_id]);

            // Update materials
            $stmt = $pdo->prepare("
                UPDATE materials 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            // Update assignments
            $stmt = $pdo->prepare("
                UPDATE assignments 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            // Update attendances
            $stmt = $pdo->prepare("
                UPDATE attendances 
                SET meeting_number = ?
                WHERE course_id = ? AND meeting_number = ?
            ");
            $stmt->execute([$meeting_number, $course_id, $old_number]);

            $pdo->commit();
            $_SESSION['success'] = "Pertemuan berhasil diperbarui tanpa kehilangan data.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Gagal memperbarui pertemuan: " . $e->getMessage();
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }

    /* === HAPUS PERTEMUAN (GURU) === */
    if ($is_teacher && isset($_POST['delete_meeting'])) {
        $meeting_id = (int)$_POST['meeting_id'];

        try {
            $stmt = $pdo->prepare("SELECT meeting_number FROM course_meetings WHERE id = ? AND course_id = ?");
            $stmt->execute([$meeting_id, $course_id]);
            $meeting = $stmt->fetch();
            
            if ($meeting) {
                // Hapus materi terkait
                $stmt = $pdo->prepare("DELETE FROM materials WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);
                
                // Hapus tugas terkait
                $stmt = $pdo->prepare("DELETE FROM assignments WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);
                
                // Hapus absensi terkait
                $stmt = $pdo->prepare("DELETE FROM attendances WHERE course_id = ? AND meeting_number = ?");
                $stmt->execute([$course_id, $meeting['meeting_number']]);
                
                // Hapus pertemuan itu sendiri
                $stmt = $pdo->prepare("DELETE FROM course_meetings WHERE id = ? AND course_id = ?");
                $stmt->execute([$meeting_id, $course_id]);
                
                $_SESSION['success'] = "Pertemuan berhasil dihapus beserta semua data terkait.";
            } else {
                $_SESSION['error'] = "Pertemuan tidak ditemukan.";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus pertemuan: " . $e->getMessage();
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }

    /* === BUAT ABSENSI (GURU) === */
    if ($is_teacher && isset($_POST['create_attendance'])) {
        $meeting_number = (int)$_POST['meeting_number'];
        $attendance_date = $_POST['attendance_date'];

        try {
            $stmt = $pdo->prepare("
                INSERT INTO attendances 
                (course_id, meeting_number, attendance_date, is_open, created_by)
                VALUES (?, ?, ?, 1, ?)
            ");
            $stmt->execute([
                $course_id, 
                $meeting_number, 
                $attendance_date, 
                $user_id
            ]);

            $_SESSION['success'] = "Absensi berhasil dibuat!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal membuat absensi: " . $e->getMessage();
        }

        header("Location: course_detail.php?id=$course_id#attendance");
        exit();
    }

    /* === TOGGLE ABSENSI (BUKA/TUTUP) === */
    if ($is_teacher && (isset($_POST['open_attendance']) || isset($_POST['close_attendance']))) {
        $attendance_id = (int)$_POST['attendance_id'];
        $new_status = isset($_POST['open_attendance']) ? 1 : 0;

        try {
            $stmt = $pdo->prepare("UPDATE attendances SET is_open = ? WHERE id = ? AND course_id = ?");
            $stmt->execute([$new_status, $attendance_id, $course_id]);

            $_SESSION['success'] = $new_status ? "Absensi berhasil dibuka!" : "Absensi berhasil ditutup!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal mengubah status absensi.";
        }

        header("Location: course_detail.php?id=$course_id#attendance");
        exit();
    }

    /* === HAPUS ABSENSI === */
    if ($is_teacher && isset($_POST['delete_attendance'])) {
        $attendance_id = (int)$_POST['attendance_id'];

        try {
            $stmt = $pdo->prepare("DELETE FROM attendances WHERE id = ? AND course_id = ?");
            $stmt->execute([$attendance_id, $course_id]);

            $_SESSION['success'] = "Absensi berhasil dihapus!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus absensi.";
        }

        header("Location: course_detail.php?id=$course_id#attendance");
        exit();
    }

    /* === UPLOAD FILE === */
    if ($is_teacher && isset($_FILES['file_upload'])) {

        $meeting_id = (int)$_POST['meeting_id'];
        $file_type  = $_POST['file_type'];
        $title      = trim($_POST['title']);
        $description = trim($_POST['description']);

        $allowed = ['pdf','doc','docx','ppt','pptx','jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['file_upload']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $_SESSION['error'] = "Format file tidak didukung.";
            header("Location: course_detail.php?id=$course_id#content");
            exit();
        }

        $stmt = $pdo->prepare("
            SELECT meeting_number
            FROM course_meetings
            WHERE id = ?
        ");
        $stmt->execute([$meeting_id]);
        $meeting = $stmt->fetch();

        if (!$meeting) {
            $_SESSION['error'] = "Pertemuan tidak ditemukan.";
            header("Location: course_detail.php?id=$course_id#content");
            exit();
        }

        $upload_dir = "../course_files/$course_id/{$meeting['meeting_number']}/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $new_name = uniqid() . '.' . $ext;
        $target = $upload_dir . $new_name;

        if (!move_uploaded_file($_FILES['file_upload']['tmp_name'], $target)) {
            $_SESSION['error'] = "Upload file gagal.";
            header("Location: course_detail.php?id=$course_id#content");
            exit();
        }

        try {
            if ($file_type === 'material') {
                $stmt = $pdo->prepare("
                    INSERT INTO materials
                    (course_id, meeting_number, title, description, file_path, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $course_id,
                    $meeting['meeting_number'],
                    $title,
                    $description,
                    $target,
                    $user_id
                ]);
            } else {
                $due_date = !empty($_POST['due_date']) 
                    ? date('Y-m-d H:i:s', strtotime($_POST['due_date'])) 
                    : null;

                $max_score = (int)($_POST['max_score'] ?? 0);

                $stmt = $pdo->prepare("
                    INSERT INTO assignments
                    (course_id, meeting_number, title, description, file_path, due_date, max_score, uploaded_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $course_id,
                    $meeting['meeting_number'],
                    $title,
                    $description,
                    $target,
                    $due_date,
                    $max_score,
                    $user_id
                ]);
            }

            $_SESSION['success'] = "File berhasil diupload.";
        } catch (PDOException $e) {
            unlink($target);
            $_SESSION['error'] = "Gagal menyimpan data.";
        }

        header("Location: course_detail.php?id=$course_id#content");
        exit();
    }
}

/* ================= DATA PERTEMUAN ================= */
$stmt = $pdo->prepare("
    SELECT *
    FROM course_meetings
    WHERE course_id = ?
    ORDER BY meeting_number ASC
");
$stmt->execute([$course_id]);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($meetings as &$m) {

    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name AS uploader_name
        FROM materials m
        JOIN users u ON u.id = m.uploaded_by
        WHERE m.course_id = ? AND m.meeting_number = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['materials'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name AS uploader_name,
        (SELECT COUNT(*) FROM submissions WHERE assignment_id = a.id) AS submission_count
        FROM assignments a
        JOIN users u ON u.id = a.uploaded_by
        WHERE a.course_id = ? AND a.meeting_number = ?
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$course_id, $m['meeting_number']]);
    $m['assignments'] = $stmt->fetchAll();
}
unset($m);

/* ================= DATA SISWA ================= */
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        s.class
    FROM enrollments e
    JOIN users u ON u.id = e.student_id
    JOIN students s ON s.user_id = u.id
    WHERE e.course_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= DATA ABSENSI ================= */
if ($is_teacher) {
    $stmt = $pdo->prepare("
        SELECT 
            a.*,
            cm.title as meeting_title,
            (SELECT COUNT(*) FROM attendance_records ar WHERE ar.attendance_id = a.id) as present_count
        FROM attendances a
        LEFT JOIN course_meetings cm ON cm.meeting_number = a.meeting_number AND cm.course_id = a.course_id
        WHERE a.course_id = ?
        ORDER BY a.meeting_number DESC, a.attendance_date DESC
    ");
    $stmt->execute([$course_id]);
    $attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Cek struktur tabel untuk debugging
try {
    $stmt = $pdo->query("DESCRIBE attendances");
    $attendance_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $attendance_columns = [];
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['course_name']) ?> - Detail Kursus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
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
    overflow-x: hidden;
}

/* ===== HEADER ===== */
.course-header {
    background: linear-gradient(135deg, var(--primary), #3a56d0);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.course-header::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,.15), transparent 70%);
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* ===== TABS ===== */
.nav-tabs .nav-link {
    border: none;
    color: var(--secondary);
    padding: .75rem 1.5rem;
    transition: .3s;
}

.nav-tabs .nav-link.active {
    color: var(--primary);
    border-bottom: 3px solid var(--primary);
    background: transparent;
    transform: translateY(-2px);
}

.nav-tabs .nav-link:hover {
    color: var(--primary);
}

/* ===== CARD ===== */
.meeting-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e0e6ed;
    box-shadow: 0 6px 20px rgba(0,0,0,.08);
    transition: .3s;
    margin-bottom: 1.5rem;
}

.meeting-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,.15);
}

.meeting-header {
    padding: 1rem 1.5rem;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-bottom: 1px solid #e0e6ed;
}

/* ===== FILE ITEM ===== */
.file-item {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e0e6ed;
    transition: .3s;
}

.file-item:hover {
    background: #f8f9fc;
    transform: translateX(6px);
}

.file-icon {
    font-size: 1.5rem;
    color: var(--secondary);
    width: 40px;
    transition: .3s;
}

.file-item:hover .file-icon {
    transform: scale(1.2);
}

/* ===== BADGE ===== */
.badge-material {
    background: linear-gradient(135deg, var(--info), #2596a8);
}

.badge-assignment {
    background: linear-gradient(135deg, var(--warning), #dda20a);
    color: black;
}

/* ===== STUDENT CARD ===== */
.student-card {
    background: white;
    border-radius: 12px;
    border: 1px solid #e0e6ed;
    padding: 1rem;
    transition: .3s;
    position: relative;
}

.student-card:hover {
    transform: translateY(-6px);
    border-color: var(--primary);
    box-shadow: 0 10px 25px rgba(0,0,0,.15);
}

.remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 30px;
    height: 30px;
    padding: 0;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ===== TAB CONTENT ===== */
.tab-content {
    background: white;
    border-radius: 0 12px 12px 12px;
    padding: 1.5rem;
    box-shadow: 0 8px 25px rgba(0,0,0,.08);
}

/* ===== BUTTON ===== */
.btn {
    transition: .3s;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,.15);
}

/* ===== EMPTY STATE ===== */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--secondary);
}

.empty-state i {
    font-size: 4rem;
    opacity: .3;
    margin-bottom: 1rem;
}

/* ===== GAME TOAST ===== */
#gameToastContainer {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.game-toast {
    min-width: 260px;
    padding: 14px 18px;
    margin-bottom: 12px;
    border-radius: 12px;
    color: white;
    display: flex;
    align-items: center;
    gap: 12px;
    font-weight: 500;
    animation: slideIn .5s ease, fadeOut .5s ease 3.5s forwards;
    box-shadow: 0 10px 25px rgba(0,0,0,.2);
}

.game-toast.success {
    background: linear-gradient(135deg, #1cc88a, #0f9e6a);
}

.game-toast.error {
    background: linear-gradient(135deg, #e74a3b, #c0392b);
}

.game-toast i {
    font-size: 1.4rem;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes fadeOut {
    to {
        opacity: 0;
        transform: translateX(100%);
    }
}

</style>

</head>
<body>
    <div id="gameToastContainer"></div>
    <div class="container py-4">
        <!-- Course Header -->
        <div class="course-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h1 class="h2 mb-2"><?= htmlspecialchars($course['course_name']) ?></h1>
                    <p class="mb-0 opacity-75">Diajar oleh: <?= htmlspecialchars($course['teacher_name']) ?></p>
                </div>
                <a href="courses.php" class="btn btn-outline-light">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    showGameToast("<?= addslashes($_SESSION['success']) ?>", "success");
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    showGameToast("<?= addslashes($_SESSION['error']) ?>", "error");
});
</script>
<?php unset($_SESSION['error']); endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs" id="courseTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="content-tab" data-bs-toggle="tab" data-bs-target="#content" type="button" role="tab">
                    <i class="fas fa-folder-open me-2"></i> Konten Kursus
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button" role="tab">
                    <i class="fas fa-users me-2"></i> Daftar Siswa (<?= count($students) ?>)
                </button>
            </li>
            <?php if ($is_teacher): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button" role="tab">
                    <i class="fas fa-calendar-check me-2"></i> Daftar Absensi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="manage-tab" data-bs-toggle="tab" data-bs-target="#manage" type="button" role="tab">
                    <i class="fas fa-cog me-2"></i> Kelola Kursus
                </button>
            </li>
            <?php endif; ?>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="courseTabsContent">
            <!-- Konten Kursus Tab -->
            <div class="tab-pane fade show active" id="content" role="tabpanel">
                <?php if (count($meetings) > 0): ?>
                    <?php foreach ($meetings as $meeting): ?>
                    <div class="meeting-card">
                        <div class="meeting-header d-flex justify-content-between align-items-center">
                            <h4 class="mb-0">
                                <i class="fas fa-folder-open text-warning me-2"></i>
                                Pertemuan <?= $meeting['meeting_number'] ?>: <?= htmlspecialchars($meeting['title']) ?>
                            </h4>
                            <?php if ($is_teacher): ?>
                            <div>
                                <button class="btn btn-sm btn-outline-primary me-2" 
                                        onclick="openEditMeetingModal(<?= $meeting['id'] ?>, <?= $meeting['meeting_number'] ?>, '<?= htmlspecialchars(addslashes($meeting['title'])) ?>', '<?= htmlspecialchars(addslashes($meeting['description'] ?? '')) ?>')">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-outline-danger me-2" 
                                        onclick="confirmDeleteMeeting(<?= $meeting['id'] ?>, 'Pertemuan <?= $meeting['meeting_number'] ?>')">
                                    <i class="fas fa-trash me-1"></i> Hapus
                                </button>
                                <button class="btn btn-sm btn-success upload-btn me-2" 
                                        onclick="openUploadModal(<?= $meeting['id'] ?>, 'material')">
                                    <i class="fas fa-file-upload me-1"></i> Materi
                                </button>
                                <button class="btn btn-sm btn-warning upload-btn" 
                                        onclick="openUploadModal(<?= $meeting['id'] ?>, 'assignment')">
                                    <i class="fas fa-tasks me-1"></i> Tugas
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="meeting-body">
                            <?php if (count($meeting['materials']) > 0 || count($meeting['assignments']) > 0): ?>
                                <?php foreach ($meeting['materials'] as $material): ?>
                                <div class="file-item">
                                    <div class="d-flex align-items-center">
                                        <div class="file-icon me-3">
                                            <?php
                                                $icon = 'fa-file';
                                                $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                                                $file_icons = [
                                                    'pdf' => 'fa-file-pdf',
                                                    'doc' => 'fa-file-word',
                                                    'docx' => 'fa-file-word',
                                                    'ppt' => 'fa-file-powerpoint',
                                                    'pptx' => 'fa-file-powerpoint',
                                                    'xls' => 'fa-file-excel',
                                                    'xlsx' => 'fa-file-excel',
                                                    'jpg' => 'fa-file-image',
                                                    'jpeg' => 'fa-file-image',
                                                    'png' => 'fa-file-image',
                                                    'txt' => 'fa-file-alt',
                                                ];
                                                if (array_key_exists($ext, $file_icons)) {
                                                    $icon = $file_icons[$ext];
                                                }
                                            ?>
                                            <i class="fas <?= $icon ?>"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1"><?= htmlspecialchars($material['title']) ?></h5>
                                            <small class="text-muted">
                                                <span class="badge badge-material me-2">Materi</span>
                                                Diupload oleh <?= htmlspecialchars($material['uploader_name']) ?> • 
                                                <?= date('d M Y H:i', strtotime($material['created_at'])) ?>
                                            </small>
                                            <?php if (!empty($material['description'])): ?>
                                            <p class="mb-0 mt-1"><?= htmlspecialchars($material['description']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <a href="../download.php?file=<?= urlencode($material['file_path']) ?>" class="btn btn-sm btn-outline-primary" title="Download">
                                            <i class="fas fa-download"></i></a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php foreach ($meeting['assignments'] as $assignment): ?>
                            <div class="file-item">
                                <div class="d-flex align-items-center">
                                    <div class="file-icon me-3">
                                        <i class="fas fa-tasks"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1"><?= htmlspecialchars($assignment['title']) ?></h5>
                                        <small class="text-muted">
                                            <span class="badge badge-assignment me-2">Tugas</span>
                                            Diupload oleh <?= htmlspecialchars($assignment['uploader_name']) ?> • 
                                            <?= date('d M Y H:i', strtotime($assignment['created_at'])) ?>
                                            <?php if ($assignment['due_date']): ?>
                                            • Batas: <?= date('d M Y H:i', strtotime($assignment['due_date'])) ?>
                                            <?php endif; ?>
                                        </small>
                                        <?php if (!empty($assignment['description'])): ?>
                                        <p class="mb-0 mt-1"><?= htmlspecialchars($assignment['description']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <a href="assignment_detail.php?id=<?= $assignment['id'] ?>" class="btn btn-sm btn-primary">
                                        <?= $is_teacher ? 'Lihat Pengumpulan' : 'Kerjakan Tugas' ?>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-folder-open fa-2x text-muted mb-3"></i>
                                <p class="text-muted">Belum ada materi atau tugas untuk pertemuan ini</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open fa-3x mb-3"></i>
                    <h4>Belum Ada Pertemuan</h4>
                    <p><?= $is_teacher ? 'Mulailah dengan membuat pertemuan pertama' : 'Guru belum membuat pertemuan untuk kursus ini' ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Daftar Siswa Tab -->
        <div class="tab-pane fade" id="students" role="tabpanel">
            <div class="row">
                <?php if (count($students) > 0): ?>
                    <?php foreach ($students as $student): ?>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="student-card">
                            <?php if ($is_teacher): ?>
                            <button class="btn btn-sm btn-danger remove-btn" 
                                    onclick="confirmRemoveStudent(<?= $student['id'] ?>, '<?= htmlspecialchars(addslashes($student['full_name'])) ?>')"
                                    title="Hapus dari kursus">
                                <i class="fas fa-times"></i>
                            </button>
                            <?php endif; ?>
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-user-circle fa-3x text-secondary"></i>
                                </div>
                                <div>
                                    <h5 class="mb-1"><?= htmlspecialchars($student['full_name']) ?></h5>
                                    <p class="mb-1 small text-muted">
                                        <i class="fas fa-envelope me-1"></i> <?= htmlspecialchars($student['email']) ?>
                                    </p>
                                    <p class="mb-0 small text-muted">
                                        <i class="fas fa-users me-1"></i> Kelas <?= htmlspecialchars($student['class']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-users fa-3x mb-3"></i>
                        <h4>Belum Ada Siswa</h4>
                        <p>Tidak ada siswa yang terdaftar dalam kursus ini</p>
                        <?php if ($is_teacher): ?>
                        <a href="enroll_students.php?course=<?= $course_id ?>" class="btn btn-primary mt-3">
                            <i class="fas fa-user-plus me-2"></i> Tambah Siswa
                        </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Daftar Absensi Tab (Hanya untuk Guru) -->
        <?php if ($is_teacher): ?>
        <div class="tab-pane fade" id="attendance" role="tabpanel">
            <?php if (isset($attendances) && count($attendances) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th><i class="fas fa-hashtag me-1"></i> Pertemuan</th>
                            <th><i class="fas fa-calendar me-1"></i> Tanggal</th>
                            <?php if (in_array('start_time', $attendance_columns) && in_array('end_time', $attendance_columns)): ?>
                            <th><i class="fas fa-clock me-1"></i> Waktu</th>
                            <?php endif; ?>
                            <th><i class="fas fa-toggle-on me-1"></i> Status</th>
                            <th><i class="fas fa-user-check me-1"></i> Hadir</th>
                            <th><i class="fas fa-cog me-1"></i> Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendances as $att): ?>
                        <?php
                            $now = new DateTime();
                            $attendance_date = $att['attendance_date'];
                            $start_time = isset($att['start_time']) ? $att['start_time'] : '00:00:00';
                            $end_time = isset($att['end_time']) ? $att['end_time'] : '23:59:59';
                            
                            $is_active = $att['is_open'] && $now >= new DateTime($attendance_date . ' ' . $start_time) && $now <= new DateTime($attendance_date . ' ' . $end_time);
                            $is_upcoming = $now < new DateTime($attendance_date . ' ' . $start_time);
                            $is_closed = !$att['is_open'] || $now > new DateTime($attendance_date . ' ' . $end_time);
                        ?>
                        <tr>
                            <td>
                                <strong>Pertemuan <?= $att['meeting_number'] ?></strong>
                                <?php if ($att['meeting_title']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($att['meeting_title']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($att['attendance_date'])) ?></td>
                            <?php if (in_array('start_time', $attendance_columns) && in_array('end_time', $attendance_columns)): ?>
                            <td>
                                <?php if (isset($att['start_time']) && isset($att['end_time'])): ?>
                                <?= date('H:i', strtotime($att['start_time'])) ?> - 
                                <?= date('H:i', strtotime($att['end_time'])) ?>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                            <td>
                                <?php if ($is_active): ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-circle-dot"></i> Aktif
                                    </span>
                                <?php elseif ($is_upcoming): ?>
                                    <span class="badge bg-info">
                                        <i class="fas fa-clock"></i> Akan Datang
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        <i class="fas fa-lock"></i> Ditutup
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-primary">
                                    <?= $att['present_count'] ?> / <?= count($students) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="attendance_detail.php?id=<?= $att['id'] ?>" 
                                       class="btn btn-outline-info" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($att['is_open']): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Tutup absensi ini?')">
                                        <input type="hidden" name="attendance_id" value="<?= $att['id'] ?>">
                                        <button type="submit" name="close_attendance" 
                                                class="btn btn-outline-danger" title="Tutup">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Buka kembali?')">
                                        <input type="hidden" name="attendance_id" value="<?= $att['id'] ?>">
                                        <button type="submit" name="open_attendance" 
                                                class="btn btn-outline-success" title="Buka">
                                            <i class="fas fa-unlock"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus absensi? Data tidak dapat dikembalikan!')">
                                        <input type="hidden" name="attendance_id" value="<?= $att['id'] ?>">
                                        <button type="submit" name="delete_attendance" 
                                                class="btn btn-outline-danger" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar-check fa-3x mb-3"></i>
                <h4>Belum Ada Absensi</h4>
                <p>Mulai buat absensi untuk pembelajaran daring</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Kelola Kursus Tab (Hanya untuk Guru) -->
        <?php if ($is_teacher): ?>
        <div class="tab-pane fade" id="manage" role="tabpanel">
            <div class="row">
                <!-- TAMBAH PERTEMUAN -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-folder-plus text-primary me-2"></i>
                                Tambah Pertemuan Baru
                            </h5>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Pertemuan Ke-</label>
                                    <input type="number" class="form-control" name="meeting_number" min="1" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Judul Pertemuan</label>
                                    <input type="text" class="form-control" name="title" placeholder="Contoh: Pengenalan HTML" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Deskripsi (Opsional)</label>
                                    <textarea class="form-control" name="description" rows="3"></textarea>
                                </div>
                                <button type="submit" name="create_meeting" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i> Buat Pertemuan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- BUAT ABSENSI -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm border-success">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-calendar-check text-success me-2"></i>
                                Buat Absensi Baru
                            </h5>
                            <form method="POST">
    <div class="mb-3">
        <label class="form-label">Pertemuan Ke-</label>
        <select class="form-select" name="meeting_number" required>
            <option value="">Pilih Pertemuan</option>
            <?php foreach ($meetings as $m): ?>
            <option value="<?= $m['meeting_number'] ?>">
                Pertemuan <?= $m['meeting_number'] ?>: <?= htmlspecialchars($m['title']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Tanggal Absensi</label>
        <input type="date" class="form-control" name="attendance_date" value="<?= date('Y-m-d') ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Waktu Mulai</label>
        <input type="time" class="form-control" name="start_time" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Waktu Selesai</label>
        <input type="time" class="form-control" name="end_time" required>
    </div>

    <button type="submit" name="create_attendance" class="btn btn-success">
        <i class="fas fa-calendar-plus me-2"></i> Buat Absensi
    </button>
</form>

                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- KELOLA SISWA -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-user-plus text-info me-2"></i>
                                Kelola Siswa
                            </h5>
                            <div class="d-grid gap-2">
                                <a href="enroll_students.php?course=<?= $course_id ?>" class="btn btn-outline-primary text-start">
                                    <i class="fas fa-user-plus me-2"></i> Tambah Siswa
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- PENGATURAN KURSUS -->
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">
                                <i class="fas fa-cog text-danger me-2"></i>
                                Pengaturan Kursus
                            </h5>
                            <div class="d-grid gap-2">
                                <a href="edit_course.php?id=<?= $course_id ?>" class="btn btn-outline-success text-start">
                                    <i class="fas fa-edit me-2"></i> Edit Informasi Kursus
                                </a>
                                <form method="POST" action="my_courses.php" class="d-inline" onsubmit="return confirm('Hapus kursus ini? Semua data terkait akan hilang.')">
                                    <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                    <button type="submit" name="delete_course" class="btn btn-outline-danger w-100 text-start">
                                        <i class="fas fa-trash me-2"></i> Hapus Kursus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadModalLabel">Upload File</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="meeting_id" id="modalMeetingId">
                <input type="hidden" name="file_type" id="modalFileType">
                <input type="hidden" name="course_id" value="<?= $course_id ?>">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Judul</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">File</label>
                        <input type="file" class="form-control" name="file_upload" required>
                    </div>
                    <div id="assignmentFields" style="display:none;">
                        <div class="mb-3">
                            <label class="form-label">Batas Waktu</label>
                            <input type="datetime-local" class="form-control" name="due_date">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nilai Maksimal</label>
                            <input type="number" class="form-control" name="max_score" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Siswa -->
<div class="modal fade" id="removeStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Konfirmasi Hapus Siswa
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="removeStudentForm">
                <input type="hidden" name="student_id" id="removeStudentId">
                <div class="modal-body">
                    <p class="mb-3">Apakah Anda yakin ingin menghapus siswa berikut dari kursus ini?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-user me-2"></i>
                        <strong id="removeStudentName"></strong>
                    </div>
                    <p class="text-muted small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        Siswa akan kehilangan akses ke semua materi dan tugas dalam kursus ini.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" name="remove_student" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i> Hapus Siswa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pertemuan -->
<div class="modal fade" id="editMeetingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>
                    Edit Pertemuan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editMeetingForm">
                <input type="hidden" name="meeting_id" id="editMeetingId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pertemuan Ke-</label>
                        <input type="number" class="form-control" name="meeting_number" 
                               id="editMeetingNumber" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Judul Pertemuan</label>
                        <input type="text" class="form-control" name="title" 
                               id="editMeetingTitle" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control" name="description" 
                                  id="editMeetingDescription" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" name="edit_meeting" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Pertemuan -->
<div class="modal fade" id="deleteMeetingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Konfirmasi Hapus Pertemuan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="deleteMeetingForm">
                <input type="hidden" name="meeting_id" id="deleteMeetingId">
                <div class="modal-body">
                    <p class="mb-3">Apakah Anda yakin ingin menghapus pertemuan berikut?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-folder-open me-2"></i>
                        <strong id="deleteMeetingName"></strong>
                    </div>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <strong>Peringatan:</strong> Semua materi, tugas, dan absensi yang terkait dengan pertemuan ini juga akan dihapus!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" name="delete_meeting" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i> Hapus Pertemuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
/* Animasi masuk card */
document.querySelectorAll('.meeting-card').forEach((card, i) => {
card.style.opacity = '0';
card.style.transform = 'translateY(20px)';
setTimeout(() => {
card.style.transition = '0.5s';
card.style.opacity = '1';
card.style.transform = 'translateY(0)';
}, i * 100);
});

/* Animasi tab */
document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('click', () => {
        const target = document.querySelector(tab.dataset.bsTarget);
        if (!target) return;
        target.style.opacity = '0';
        setTimeout(() => {
            target.style.transition = '.3s';
            target.style.opacity = '1';
        }, 200);
    });
});

// Aktifkan tab berdasarkan hash URL
if (window.location.hash) {
    const tabEl = document.querySelector(`[data-bs-target="${window.location.hash}"]`);
    if (tabEl) {
        const tab = new bootstrap.Tab(tabEl);
        tab.show();
    }
}

});
// Fungsi untuk membuka modal upload
function openUploadModal(meetingId, fileType) {
document.getElementById('modalMeetingId').value = meetingId;
document.getElementById('modalFileType').value = fileType;

if (fileType === 'assignment') {
    document.getElementById('assignmentFields').style.display = 'block';
} else {
    document.getElementById('assignmentFields').style.display = 'none';
}

// Reset form
document.querySelector('#uploadModal form').reset();
document.getElementById('modalMeetingId').value = meetingId;
document.getElementById('modalFileType').value = fileType;

// Tampilkan modal
const modal = new bootstrap.Modal(document.getElementById('uploadModal'));
modal.show();

}
// Fungsi untuk konfirmasi hapus siswa
function confirmRemoveStudent(studentId, studentName) {
document.getElementById('removeStudentId').value = studentId;
document.getElementById('removeStudentName').textContent = studentName;
const modal = new bootstrap.Modal(document.getElementById('removeStudentModal'));
modal.show();

}
// Fungsi untuk membuka modal edit pertemuan
function openEditMeetingModal(meetingId, meetingNumber, title, description) {
document.getElementById('editMeetingId').value = meetingId;
document.getElementById('editMeetingNumber').value = meetingNumber;
document.getElementById('editMeetingTitle').value = title;
document.getElementById('editMeetingDescription').value = description;

const modal = new bootstrap.Modal(document.getElementById('editMeetingModal'));
modal.show();

}
// Fungsi untuk konfirmasi hapus pertemuan
function confirmDeleteMeeting(meetingId, meetingName) {
document.getElementById('deleteMeetingId').value = meetingId;
document.getElementById('deleteMeetingName').textContent = meetingName;
const modal = new bootstrap.Modal(document.getElementById('deleteMeetingModal'));
modal.show();
}
// Toast notification
function showGameToast(message, type = 'success') {
const container = document.getElementById('gameToastContainer');
if (!container) return;
const toast = document.createElement('div');
toast.className = `game-toast ${type}`;
toast.innerHTML = `
    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i>
    <span>${message}</span>
`;

container.appendChild(toast);

setTimeout(() => {
    toast.remove();
}, 4000);
}
</script>
<?php require_once '../includes/footer.php'; ?>
</body>
</html>x