<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$course_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$is_teacher = isTeacher();

// Verifikasi akses kursus
$stmt = $pdo->prepare("SELECT c.*, u.full_name as teacher_name 
                      FROM courses c 
                      JOIN users u ON c.teacher_id = u.id 
                      WHERE c.id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

// Handle pembuatan pertemuan baru (guru saja)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle penghapusan siswa dari kelas
    if (isset($_POST['remove_student']) && $is_teacher) {
        $student_id = (int)$_POST['student_id'];
        
        try {
            // Ambil nama siswa untuk notifikasi
            $stmt = $pdo->prepare("SELECT u.full_name FROM users u 
                                  JOIN enrollments e ON u.id = e.student_id 
                                  WHERE e.course_id = ? AND e.student_id = ?");
            $stmt->execute([$course_id, $student_id]);
            $student = $stmt->fetch();
            
            if ($student) {
                // Hapus enrollment
                $stmt = $pdo->prepare("DELETE FROM enrollments WHERE course_id = ? AND student_id = ?");
                $stmt->execute([$course_id, $student_id]);
                
                $_SESSION['success'] = "Siswa " . htmlspecialchars($student['full_name']) . " berhasil dihapus dari kursus";
            } else {
                $_SESSION['error'] = "Siswa tidak ditemukan dalam kursus ini";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus siswa: " . $e->getMessage();
        }
        header("Location: course_detail.php?id=$course_id#students");
        exit();
    }
    
    if (isset($_POST['create_meeting']) && $is_teacher) {
        $meeting_number = (int)$_POST['meeting_number'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO course_meetings (course_id, meeting_number, title, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $meeting_number, $title, $description]);
            $_SESSION['success'] = "Pertemuan $meeting_number berhasil dibuat";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal membuat pertemuan: " . $e->getMessage();
        }
        header("Location: course_detail.php?id=$course_id");
        exit();
    
    }
    // Handle upload file
if (isset($_FILES['file_upload'])) {
    $meeting_id = $_POST['meeting_id'];
    $file_type = $_POST['file_type'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    // Validasi file
    $allowed_types = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
    $file_ext = strtolower(pathinfo($_FILES['file_upload']['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_ext, $allowed_types)) {
        $_SESSION['error'] = "Jenis file tidak didukung. Hanya PDF, DOC, PPT, JPG, PNG yang diizinkan";
        header("Location: course_detail.php?id=$course_id");
        exit();
    }
    
    // Get meeting info
    $stmt = $pdo->prepare("SELECT meeting_number FROM course_meetings WHERE id = ?");
    $stmt->execute([$meeting_id]);
    $meeting = $stmt->fetch();
    
    // Buat direktori jika belum ada
    $upload_dir = "../course_files/$course_id/{$meeting['meeting_number']}/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_name = basename($_FILES['file_upload']['name']);
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_path = $upload_dir . $new_file_name;
    
    if (move_uploaded_file($_FILES['file_upload']['tmp_name'], $target_path)) {
        try {
            if ($file_type === 'material') {
                $stmt = $pdo->prepare("INSERT INTO materials (course_id, meeting_number, title, description, file_path, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$course_id, $meeting['meeting_number'], $title, $description, $target_path, $user_id]);
            } else {
                $due_date = !empty($_POST['due_date']) ? date('Y-m-d H:i:s', strtotime($_POST['due_date'])) : null;
                $max_score = !empty($_POST['max_score']) ? (int)$_POST['max_score'] : 0;
                
                // Pastikan struktur tabel assignments sesuai
                $stmt = $pdo->prepare("INSERT INTO assignments (course_id, meeting_number, title, description, file_path, due_date, max_score, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$course_id, $meeting['meeting_number'], $title, $description, $target_path, $due_date, $max_score, $user_id]);
            }
            
            $_SESSION['success'] = "File berhasil diupload";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menyimpan data: " . $e->getMessage();
            unlink($target_path); // Hapus file yang sudah diupload jika gagal
        }
    } else {
        $_SESSION['error'] = "Gagal mengupload file";
    }
    header("Location: course_detail.php?id=$course_id");
    exit();
}
}

// Ambil data pertemuan dari course_meetings
$stmt = $pdo->prepare("SELECT * FROM course_meetings WHERE course_id = ? ORDER BY meeting_number ASC");
$stmt->execute([$course_id]);
$meetings = $stmt->fetchAll();

// Ambil materi dan tugas per pertemuan
foreach ($meetings as &$meeting) {
    // Ambil materi
    $stmt = $pdo->prepare("SELECT m.*, u.full_name as uploader_name 
                          FROM materials m
                          JOIN users u ON m.uploaded_by = u.id
                          WHERE m.course_id = ? AND m.meeting_number = ? 
                          ORDER BY m.created_at DESC");
    $stmt->execute([$course_id, $meeting['meeting_number']]);
    $meeting['materials'] = $stmt->fetchAll();
    
    // Ambil tugas
    $stmt = $pdo->prepare("SELECT a.*, 
                          (SELECT COUNT(*) FROM submissions WHERE assignment_id = a.id) as submission_count,
                          u.full_name as uploader_name
                          FROM assignments a
                          JOIN users u ON a.uploaded_by = u.id
                          WHERE a.course_id = ? AND a.meeting_number = ? 
                          ORDER BY a.created_at DESC");
    $stmt->execute([$course_id, $meeting['meeting_number']]);
    $meeting['assignments'] = $stmt->fetchAll();
}
unset($meeting);

// Ambil data siswa yang terdaftar
$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.email, u.class 
    FROM enrollments e 
    JOIN users u ON e.student_id = u.id 
    WHERE e.course_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$course_id]);
$students = $stmt->fetchAll();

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
        }
        
        .course-header {
            background: linear-gradient(135deg, var(--primary) 0%, #3a56d0 100%);
            color: white;
            padding: 2rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .nav-tabs .nav-link {
            color: var(--secondary);
            font-weight: 500;
            border: none;
            padding: 0.75rem 1.5rem;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary);
            border-bottom: 3px solid var(--primary);
            background: transparent;
        }
        
        .meeting-card {
            border-radius: 0.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 1.5rem;
            border: 1px solid #e0e6ed;
        }
        
        .meeting-header {
            background-color: #f8f9fa;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e0e6ed;
            border-radius: 0.5rem 0.5rem 0 0;
        }
        
        .file-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e0e6ed;
            transition: background-color 0.2s;
        }
        
        .file-item:hover {
            background-color: #f8f9fa;
        }
        
        .file-icon {
            font-size: 1.5rem;
            color: var(--secondary);
            width: 40px;
        }
        
        .badge-material {
            background-color: var(--info);
        }
        
        .badge-assignment {
            background-color: var(--warning);
            color: #000;
        }
        
        .student-card {
            border-radius: 0.5rem;
            border: 1px solid #e0e6ed;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s;
            position: relative;
        }
        
        .student-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .student-card .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .student-card:hover .remove-btn {
            opacity: 1;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--secondary);
        }
        
        .tab-content {
            background-color: white;
            border-radius: 0 0.5rem 0.5rem 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .upload-btn {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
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
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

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
                                <!-- Materi -->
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
                                            <i class="fas fa-download"></i>
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <!-- Tugas -->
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
                                        onclick="confirmRemoveStudent(<?= $student['id'] ?>, '<?= htmlspecialchars($student['full_name'], ENT_QUOTES) ?>')"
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
            
            <!-- Kelola Kursus Tab (Hanya untuk Guru) -->
            <?php if ($is_teacher): ?>
            <div class="tab-pane fade" id="manage" role="tabpanel">
                <div class="row">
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
                                    <form method="POST" action="my_courses.php" class="d-inline">
                                        <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                        <button type="submit" name="delete_course" class="btn btn-outline-danger w-100 text-start" 
                                                onclick="return confirm('Hapus kursus ini? Semua data terkait akan hilang.')">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Aktifkan tab berdasarkan hash URL
        document.addEventListener('DOMContentLoaded', function() {
            if (window.location.hash) {
                const tabTrigger = new bootstrap.Tab(document.querySelector(
                    `[data-bs-target="${window.location.hash}"]`
                ));
                if (tabTrigger) {
                    tabTrigger.show();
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
            
            // Tampilkan modal
            var modal = new bootstrap.Modal(document.getElementById('uploadModal'));
            modal.show();
        }
        
        // Fungsi untuk konfirmasi hapus siswa
        function confirmRemoveStudent(studentId, studentName) {
            document.getElementById('removeStudentId').value = studentId;
            document.getElementById('removeStudentName').textContent = studentName;
            
            var modal = new bootstrap.Modal(document.getElementById('removeStudentModal'));
            modal.show();
        }
        
        // Auto-hide alerts setelah 5 detik
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>