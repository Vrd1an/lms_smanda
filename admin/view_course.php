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

try {
    // Get course details with teacher name
    $stmt = $pdo->prepare("
        SELECT c.id, c.course_name, c.description, u.full_name as teacher_name, u.email as teacher_email
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) {
        $_SESSION['error'] = "Mata pelajaran tidak ditemukan";
        header("Location: manage_courses.php");
        exit();
    }

    // Get filter parameters
    $filter = isset($_GET['filter']) ? $_GET['filter'] : '';
    $class_filter = isset($_GET['class_filter']) ? $_GET['class_filter'] : '';

    // Get students enrolled in this course with filters
    $sql_enrolled = "
        SELECT u.id, u.full_name, u.nis, u.username, u.email, u.role, u.class
        FROM enrollments e
        JOIN users u ON e.student_id = u.id
        WHERE e.course_id = ? AND u.role = 'student'
    ";
    
    $params_enrolled = [$course_id];
    
    if (!empty($filter)) {
        $sql_enrolled .= " AND (u.full_name LIKE ? OR u.nis LIKE ? OR u.username LIKE ?)";
        $search_term = "%$filter%";
        array_push($params_enrolled, $search_term, $search_term, $search_term);
    }
    
    if (!empty($class_filter)) {
        $sql_enrolled .= " AND u.class = ?";
        array_push($params_enrolled, $class_filter);
    }
    
    $stmt = $pdo->prepare($sql_enrolled);
    $stmt->execute($params_enrolled);
    $enrolled_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get all available students (not enrolled in this course) with filters
    $sql_available = "
        SELECT u.id, u.full_name, u.nis, u.username, u.email, u.role, u.class
        FROM users u
        WHERE u.role = 'student' 
        AND u.id NOT IN (
            SELECT student_id FROM enrollments WHERE course_id = ?
        )
    ";
    
    $params_available = [$course_id];
    
    if (!empty($filter)) {
        $sql_available .= " AND (u.full_name LIKE ? OR u.nis LIKE ? OR u.username LIKE ?)";
        $search_term = "%$filter%";
        array_push($params_available, $search_term, $search_term, $search_term);
    }
    
    if (!empty($class_filter)) {
        $sql_available .= " AND u.class = ?";
        array_push($params_available, $class_filter);
    }
    
    $stmt = $pdo->prepare($sql_available);
    $stmt->execute($params_available);
    $available_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get distinct classes for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT class FROM users WHERE class IS NOT NULL AND class != '' ORDER BY class");
    $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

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
    <title>Detail Mata Pelajaran</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e73df;
            --success: #1cc88a;
            --danger: #e74a3b;
            --warning: #f6c23e;
        }
        .card {
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        .table th {
            background-color: #f8f9fc;
        }
        .page-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .course-header {
            background-color: #f8f9fc;
            border-radius: 0.35rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .badge-enrolled {
            background-color: var(--success);
        }
        .badge-available {
            background-color: var(--warning);
        }
        .badge-teacher {
            background-color: var(--primary);
        }
        .badge-student {
            background-color: var(--success);
        }
        .badge-class {
            background-color: var(--danger);
        }
        .form-check-input {
            width: 1.2em;
            height: 1.2em;
            margin-top: 0;
        }
        .filter-section {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 0.35rem;
            margin-bottom: 1.5rem;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header with Back Button -->
        <div class="page-header">
            <a href="manage_courses.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-book-open me-2"></i> Detail Mata Pelajaran
            </h1>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Course Information -->
        <div class="course-header">
            <div class="row">
                <div class="col-md-8">
                    <h2><?= htmlspecialchars($course['course_name']) ?></h2>
                    <p class="lead"><?= htmlspecialchars($course['description']) ?></p>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Informasi Pengajar</h5>
                            <p class="card-text">
                                <strong>Nama:</strong> <?= htmlspecialchars($course['teacher_name'] ?? 'Belum ditentukan') ?><br>
                                <?php if ($course['teacher_email']): ?>
                                    <strong>Email:</strong> <?= htmlspecialchars($course['teacher_email']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="">
                <input type="hidden" name="id" value="<?= $course_id ?>">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="filter" class="form-label">Cari Siswa:</label>
                            <input type="text" class="form-control" id="filter" name="filter" 
                                   value="<?= htmlspecialchars($filter) ?>" placeholder="Nama/NIS/Username">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="class_filter" class="form-label">Filter Kelas:</label>
                            <select class="form-select" id="class_filter" name="class_filter">
                                <option value="">Semua Kelas</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= htmlspecialchars($class) ?>" 
                                        <?= $class_filter == $class ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($class) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="mb-3">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-1"></i> Filter
                            </button>
                            <a href="view_course.php?id=<?= $course_id ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-sync-alt me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Students Enrolled -->
        <div class="card mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-users me-1"></i> Siswa yang Terdaftar
                </h6>
                <span class="badge badge-enrolled rounded-pill">
                    <?= count($enrolled_students) ?> Siswa
                </span>
            </div>
            <div class="card-body">
                <?php if (count($enrolled_students) > 0): ?>
                    <form method="POST" action="unenroll_students.php" id="enrolledForm">
                        <input type="hidden" name="course_id" value="<?= $course_id ?>">
                        
                        <div class="action-buttons">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllEnrolled">
                                <i class="fas fa-check-circle me-1"></i> Pilih Semua
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllEnrolled">
                                <i class="fas fa-times-circle me-1"></i> Batal Pilih
                            </button>
                            <button type="submit" name="unenroll_students" class="btn btn-sm btn-danger ms-auto" 
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus siswa terpilih dari mata pelajaran ini?')">
                                <i class="fas fa-user-minus me-1"></i> Hapus Siswa Terpilih
                            </button>
                            <a href="export_enrolled.php?course_id=<?= $course_id ?>&filter=<?= urlencode($filter) ?>&class_filter=<?= urlencode($class_filter) ?>" 
                               class="btn btn-sm btn-success">
                                <i class="fas fa-file-excel me-1"></i> Export Excel
                            </a>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40px">Pilih</th>
                                        <th>No</th>
                                        <th>Nama Lengkap</th>
                                        <th>NIS</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Kelas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrolled_students as $index => $student): ?>
                                        <tr>
                                            <td class="text-center">
                                                <input type="checkbox" name="student_ids[]" 
                                                       value="<?= $student['id'] ?>" 
                                                       class="form-check-input enrolled-checkbox">
                                            </td>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                                            <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($student['username']) ?></td>
                                            <td><?= htmlspecialchars($student['email']) ?></td>
                                            <td>
                                                <?php if (!empty($student['class'])): ?>
                                                    <span class="badge badge-class"><?= htmlspecialchars($student['class']) ?></span>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="../students/view_student.php?id=<?= $student['id'] ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-user-circle me-1"></i> Profil
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        Belum ada siswa yang terdaftar dalam mata pelajaran ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Available Students -->
<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-user-plus me-1"></i> Siswa yang Tersedia
        </h6>
        <span class="badge badge-available rounded-pill">
            <?= count($available_students) ?> Siswa Tersedia
        </span>
    </div>
    <div class="card-body">
        <?php if (count($available_students) > 0): ?>
            <form method="POST" action="enroll_students.php" id="availableForm">
                <input type="hidden" name="course_id" value="<?= $course_id ?>">
                
                <div class="action-buttons">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllAvailable">
                        <i class="fas fa-check-circle me-1"></i> Pilih Semua
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllAvailable">
                        <i class="fas fa-times-circle me-1"></i> Batal Pilih
                    </button>
                    <button type="submit" name="enroll_students" class="btn btn-sm btn-primary ms-auto">
                        <i class="fas fa-user-plus me-1"></i> Tambah Siswa Terpilih
                    </button>
                    <a href="export_available.php?course_id=<?= $course_id ?>&filter=<?= urlencode($filter) ?>&class_filter=<?= urlencode($class_filter) ?>" 
                       class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel me-1"></i> Export Excel
                    </a>
                    <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="fas fa-file-import me-1"></i> Import Excel
                    </button>   
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th width="40px">Pilih</th>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>NIS</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Kelas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($available_students as $index => $student): ?>
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" name="student_ids[]" 
                                               value="<?= $student['id'] ?>" 
                                               class="form-check-input available-checkbox">
                                    </td>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars($student['full_name']) ?></td>
                                    <td><?= htmlspecialchars($student['nis'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($student['username']) ?></td>
                                    <td><?= htmlspecialchars($student['email']) ?></td>
                                    <td>
                                        <?php if (!empty($student['class'])): ?>
                                            <span class="badge badge-class"><?= htmlspecialchars($student['class']) ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i> Semua siswa sudah terdaftar dalam mata pelajaran ini.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Perbaikan untuk button Pilih Semua di siswa tersedia
    document.addEventListener('DOMContentLoaded', function() {
        // Fungsi untuk siswa terdaftar
        const selectAllEnrolled = document.getElementById('selectAllEnrolled');
        const deselectAllEnrolled = document.getElementById('deselectAllEnrolled');
        
        if (selectAllEnrolled && deselectAllEnrolled) {
            selectAllEnrolled.addEventListener('click', function() {
                document.querySelectorAll('.enrolled-checkbox').forEach(checkbox => {
                    checkbox.checked = true;
                });
            });
            
            deselectAllEnrolled.addEventListener('click', function() {
                document.querySelectorAll('.enrolled-checkbox').forEach(checkbox => {
                    checkbox.checked = false;
                });
            });
        }
        
        // Fungsi untuk siswa tersedia - DIPERBAIKI
        const selectAllAvailable = document.getElementById('selectAllAvailable');
        const deselectAllAvailable = document.getElementById('deselectAllAvailable');
        
        if (selectAllAvailable && deselectAllAvailable) {
            selectAllAvailable.addEventListener('click', function() {
                const checkboxes = document.querySelectorAll('.available-checkbox');
                if (checkboxes.length > 0) {
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = true;
                    });
                }
            });
            
            deselectAllAvailable.addEventListener('click', function() {
                const checkboxes = document.querySelectorAll('.available-checkbox');
                if (checkboxes.length > 0) {
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = false;
                    });
                }
            });
        }
    });
</script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>