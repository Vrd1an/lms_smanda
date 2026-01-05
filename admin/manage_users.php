<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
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
        u.id,
        u.full_name,
        u.username,
        u.email,
        s.nis,
        s.class
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.role = 'student'
";

$params = [];

if ($search_student !== '') {
    $sql_students .= " 
        AND (u.full_name LIKE ? 
        OR s.nis LIKE ? 
        OR u.username LIKE ? 
        OR u.email LIKE ?)";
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

/* kelas list */
$classes = $pdo->query("
    SELECT DISTINCT class 
    FROM students 
    ORDER BY class
")->fetchAll(PDO::FETCH_COLUMN);

/* ================= TEACHERS ================= */
$search_teacher = trim($_GET['search_teacher'] ?? '');

$sql_teachers = "
    SELECT 
        u.id,
        u.full_name,
        u.username,
        u.email,
        t.nip,
        t.nuptk,
        sub.name AS subject
    FROM users u
    JOIN teachers t ON t.user_id = u.id
    JOIN subjects sub ON sub.id = t.subject_id
    WHERE u.role = 'teacher'
";

$paramsT = [];

if ($search_teacher !== '') {
    $sql_teachers .= "
        AND (
            u.full_name LIKE ?
            OR u.username LIKE ?
            OR u.email LIKE ?
            OR t.nip LIKE ?
            OR t.nuptk LIKE ?
            OR sub.name LIKE ?
        )";
    $q = "%$search_teacher%";
    $paramsT = [$q, $q, $q, $q, $q, $q];
}

$sql_teachers .= " ORDER BY u.full_name";
$stmtT = $pdo->prepare($sql_teachers);
$stmtT->execute($paramsT);
$teachers = $stmtT->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pengguna</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: Poppins
        }

        body {
            background: #f4f7fb
        }

        .container {
            max-width: 1200px;
            margin: 30px auto
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06)
        }

        .badge-nip {
            background: #0d6efd
        }

        .badge-nuptk {
            background: #198754
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
            gap: 12px;
        }

        .page-header h3 {
            margin: 0;
            font-weight: 700
        }

        .sub-title {
            color: #6c757d;
            font-size: .95rem
        }

        .table thead th {
            background: #f8f9fc;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="page-header">
            <h3 class="mb-0">Kelola Siswa & Guru</h3>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                ← Kembali
            </a>
        </div>



        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'];
            unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'];
            unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'students' ? 'active' : '' ?>" href="?tab=students">Siswa</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'teachers' ? 'active' : '' ?>" href="?tab=teachers">Guru</a>
            </li>
        </ul>

        <!-- ================= STUDENTS ================= -->
        <?php if ($tab === 'students'): ?>
            <div class="card p-3 mb-4">
                <form method="get" class="row g-2">
                    <input type="hidden" name="tab" value="students">
                    <div class="col-md-4">
                        <input type="text" name="search_student" class="form-control" placeholder="Cari siswa..."
                            value="<?= htmlspecialchars($search_student) ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="class" class="form-select" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= $classFilter === $c ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5 text-end">
                        <a href="add_student.php" class="btn btn-primary">+ Tambah Siswa</a>
                    </div>
                </form>
            </div>

            <div class="card p-3">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Email</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td><?= htmlspecialchars($s['nis']) ?></td>
                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                <td><?= htmlspecialchars($s['class']) ?></td>
                                <td><?= htmlspecialchars($s['email']) ?></td>
                                <td>
                                    <a href="edit_student.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                                        <input type="hidden" name="role" value="student">
                                        <input type="hidden" name="delete_user">
                                        <button class="btn btn-sm btn-danger"
                                            onclick="return confirm('Hapus siswa?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- ================= TEACHERS ================= -->
        <?php if ($tab === 'teachers'): ?>
            <div class="card p-3 mb-4">
                <form method="get" class="row g-2">
                    <input type="hidden" name="tab" value="teachers">
                    <div class="col-md-4">
                        <input type="text" name="search_teacher" class="form-control" placeholder="Cari guru / mapel..."
                            value="<?= htmlspecialchars($search_teacher) ?>">
                    </div>
                    <div class="col-md-8 text-end">
                        <a href="add_teacher.php" class="btn btn-primary">+ Tambah Guru</a>
                    </div>
                </form>
            </div>

            <div class="card p-3">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Identitas</th>
                            <th>Nama</th>
                            <th>Mata Pelajaran</th>
                            <th>Email</th>
                            <th style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $t): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($t['nip'])): ?>
                                        <span class="badge badge-nip">NIP</span> <?= htmlspecialchars($t['nip']) ?>
                                    <?php else: ?>
                                        <span class="badge badge-nuptk">NUPTK</span> <?= htmlspecialchars($t['nuptk']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['full_name']) ?></td>
                                <td><?= htmlspecialchars($t['subject']) ?></td>
                                <td><?= htmlspecialchars($t['email']) ?></td>
                                <td>
                                    <a href="edit_teacher.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                        <input type="hidden" name="role" value="teacher">
                                        <input type="hidden" name="delete_user">
                                        <button class="btn btn-sm btn-danger"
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
</body>

</html>