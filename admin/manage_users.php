<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit();
}

/* ================= DELETE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int) $_POST['user_id'];
    $role = $_POST['role'];

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = ?");
        $stmt->execute([$user_id, $role]);
        $_SESSION['success'] = ucfirst($role) . " berhasil dihapus.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus data (masih terhubung dengan data lain).";
    }

    header('Location: manage_users.php?tab=' . ($role === 'teacher' ? 'teachers' : 'students'));
    exit();
}

/* ================= TAB ================= */
$tab = $_GET['tab'] ?? 'students';

/* ================= STUDENTS ================= */
$search_student = trim($_GET['search_student'] ?? '');
$classFilter = trim($_GET['class'] ?? '');

$sql_students = "
    SELECT 
        u.id, u.full_name, u.username, u.email,
        s.nis, s.class
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.role = 'student'
";
$params = [];

if ($search_student !== '') {
    $sql_students .= " AND (u.full_name LIKE ? OR s.nis LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $q = "%$search_student%";
    $params = [$q, $q, $q, $q];
}

if ($classFilter !== '') {
    $sql_students .= " AND s.class = ?";
    $params[] = $classFilter;
}

$sql_students .= " ORDER BY s.class, u.full_name";
$stmt = $pdo->prepare($sql_students);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$classes = $pdo->query("SELECT DISTINCT class FROM students ORDER BY class")->fetchAll(PDO::FETCH_COLUMN);

/* ================= TEACHERS ================= */
$search_teacher = trim($_GET['search_teacher'] ?? '');

$sql_teachers = "
    SELECT 
        u.id, u.full_name, u.username, u.email,
        t.nip, t.nuptk,
        sub.name AS subject
    FROM users u
    JOIN teachers t ON t.user_id = u.id
    JOIN subjects sub ON sub.id = t.subject_id
    WHERE u.role = 'teacher'
";
$paramsT = [];

if ($search_teacher !== '') {
    $sql_teachers .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR t.nip LIKE ? OR t.nuptk LIKE ? OR sub.name LIKE ?)";
    $q = "%$search_teacher%";
    $paramsT = [$q, $q, $q, $q, $q, $q];
}

$sql_teachers .= " ORDER BY u.full_name";
$stmtT = $pdo->prepare($sql_teachers);
$stmtT->execute($paramsT);
$teachers = $stmtT->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kelola Pengguna</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-title {
            color: white;
            font-size: 42px;
            font-weight: 900;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
        }

        .premium-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.5);
            margin-bottom: 2rem;
        }

        .nav-tabs {
            border-bottom: 2px solid #e3e6f0;
        }

        .nav-tabs .nav-link {
            color: #718096;
            font-weight: 600;
            border: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .nav-tabs .nav-link:hover {
            color: #4e73df;
        }

        .nav-tabs .nav-link.active {
            color: #4e73df;
            border-bottom-color: #4e73df;
            background: none;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: #f8f9fc;
            color: #2d3748;
            font-weight: 700;
            border: none;
            padding: 1rem;
        }

        .table tbody tr {
            transition: all 0.2s;
        }

        .table tbody tr:hover {
            background: #f8f9fc;
            transform: scale(1.01);
        }

        .role-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .role-student {
            background: #dcfce7;
            color: #15803d;
        }

        .role-teacher {
            background: #e0e7ff;
            color: #4338ca;
        }

        .btn-action {
            border-radius: 10px;
            font-weight: 600;
            padding: 6px 14px;
        }
    </style>
</head>

<body>
    <div class="admin-container">
        <div class="page-header">
            <h1 class="page-title">Kelola Pengguna</h1>
            <p class="page-subtitle">Manajemen Siswa & Guru</p>
        </div>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="premium-card">
            <ul class="nav nav-tabs mb-4">
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'students' ? 'active' : '' ?>" href="?tab=students">
                        <i class="fas fa-user-graduate me-2"></i>Siswa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'teachers' ? 'active' : '' ?>" href="?tab=teachers">
                        <i class="fas fa-chalkboard-teacher me-2"></i>Guru
                    </a>
                </li>
            </ul>

            <!-- STUDENTS TAB -->
            <?php if ($tab === 'students'): ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <form method="get">
                            <input type="hidden" name="tab" value="students">
                            <input type="text" name="search_student" class="form-control" placeholder="🔍 Cari siswa..."
                                value="<?= htmlspecialchars($search_student) ?>">
                        </form>
                    </div>
                    <div class="col-md-3">
                        <form method="get">
                            <input type="hidden" name="tab" value="students">
                            <select name="class" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Kelas</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= htmlspecialchars($c) ?>" <?= $classFilter === $c ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <div class="col-md-5 text-end">
                        <a href="add_student.php" class="btn btn-success btn-action">
                            <i class="fas fa-user-plus me-2"></i>Tambah Siswa
                        </a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Email</th>
                                <th width="140">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td><?= htmlspecialchars($s['nis']) ?></td>
                                    <td><?= htmlspecialchars($s['full_name']) ?></td>
                                    <td><span class="role-badge role-student"><?= htmlspecialchars($s['class']) ?></span></td>
                                    <td><?= htmlspecialchars($s['email']) ?></td>
                                    <td>
                                        <a href="edit_student.php?id=<?= $s['id'] ?>"
                                            class="btn btn-sm btn-warning btn-action">Edit</a>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                                            <input type="hidden" name="role" value="student">
                                            <input type="hidden" name="delete_user">
                                            <button class="btn btn-sm btn-danger btn-action"
                                                onclick="return confirm('Hapus siswa?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- TEACHERS TAB -->
            <?php if ($tab === 'teachers'): ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <form method="get">
                            <input type="hidden" name="tab" value="teachers">
                            <input type="text" name="search_teacher" class="form-control"
                                placeholder="🔍 Cari guru / mapel..." value="<?= htmlspecialchars($search_teacher) ?>">
                        </form>
                    </div>
                    <div class="col-md-5 text-end">
                        <a href="add_teacher.php" class="btn btn-primary btn-action">
                            <i class="fas fa-user-plus me-2"></i>Tambah Guru
                        </a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Identitas</th>
                                <th>Nama</th>
                                <th>Mata Pelajaran</th>
                                <th>Email</th>
                                <th width="140">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $t): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($t['nip'])): ?>
                                            <span class="role-badge" style="background: #0d6efd; color: white;">NIP</span>
                                            <?= htmlspecialchars($t['nip']) ?>
                                        <?php else: ?>
                                            <span class="role-badge" style="background: #198754; color: white;">NUPTK</span>
                                            <?= htmlspecialchars($t['nuptk']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($t['full_name']) ?></td>
                                    <td><span class="role-badge role-teacher"><?= htmlspecialchars($t['subject']) ?></span></td>
                                    <td><?= htmlspecialchars($t['email']) ?></td>
                                    <td>
                                        <a href="edit_teacher.php?id=<?= $t['id'] ?>"
                                            class="btn btn-sm btn-warning btn-action">Edit</a>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                            <input type="hidden" name="role" value="teacher">
                                            <input type="hidden" name="delete_user">
                                            <button class="btn btn-sm btn-danger btn-action"
                                                onclick="return confirm('Hapus guru?')">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center">
            <a href="dashboard.php" class="btn btn-light btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>