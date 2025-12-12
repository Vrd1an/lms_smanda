<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

// Export handling (students / teachers)
if (isset($_GET['export'])) {
    if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        header('HTTP/1.1 500 Internal Server Error');
        echo "Export ke Excel memerlukan library PhpSpreadsheet. Jalankan:\n\ncomposer require phpoffice/phpspreadsheet\n";
        exit();
    }

    $which = $_GET['export'];
    if (!in_array($which, ['students','teachers'])) {
        header('HTTP/1.1 400 Bad Request');
        echo 'Invalid export';
        exit();
    }

    $classFilterExport = trim($_GET['class'] ?? '');
    $searchStudentExport = trim($_GET['search_student'] ?? '');
    $searchTeacherExport = trim($_GET['search_teacher'] ?? '');

    try {
        if ($which === 'students') {
            // explicit columns and escape `class`
            $sql = "SELECT `id`,`nis`,`full_name`,`username`,`email`,`class`,`role`,`created_at`
                    FROM `users`
                    WHERE `role` = 'student' ";
            $params = [];
            if ($classFilterExport !== '') {
                $sql .= " AND `class` = ? ";
                $params[] = $classFilterExport;
            }
            if ($searchStudentExport !== '') {
                $sql .= " AND (`full_name` LIKE ? OR `nis` LIKE ? OR `username` LIKE ? OR `email` LIKE ?)";
                $s = "%{$searchStudentExport}%";
                $params = array_merge($params, [$s,$s,$s,$s]);
            }
            $sql .= " ORDER BY `class`, `full_name`";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $filename = 'students_' . date('Ymd_His') . '.xlsx';
            $headers = ['NIS','Full Name','Username','Email','Class','Role','Created At'];
        } else {
            $sql = "SELECT `id`, COALESCE(`nip`,'') AS nip, COALESCE(`nuptk`,'') AS nuptk, `full_name`, `username`, `email`, `role`, `created_at`
                    FROM `users`
                    WHERE `role` = 'teacher' ";
            $params = [];
            if ($searchTeacherExport !== '') {
                $sql .= " AND (`full_name` LIKE ? OR `username` LIKE ? OR `email` LIKE ? OR `nip` LIKE ? OR `nuptk` LIKE ?)";
                $s = "%{$searchTeacherExport}%";
                $params = [$s,$s,$s,$s,$s];
            }
            $sql .= " ORDER BY `full_name`";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $filename = 'teachers_' . date('Ymd_His') . '.xlsx';
            $headers = ['NIP','NUPTK','Full Name','Username','Email','Role','Created At'];
        }

        // (the PhpSpreadsheet code to create file is same as before)
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $colIndex = 1;
        foreach ($headers as $h) {
            $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex) . '1';
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true);
            $colIndex++;
        }
        $rowNum = 2;
        foreach ($rows as $r) {
            $col = 1;
            if ($which === 'students') {
                $values = [$r['nis'],$r['full_name'],$r['username'],$r['email'],$r['class'],$r['role']];
                $created = $r['created_at'];
            } else {
                $values = [$r['nip'],$r['nuptk'],$r['full_name'],$r['username'],$r['email'],$r['role']];
                $created = $r['created_at'];
            }
            foreach ($values as $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                $sheet->setCellValue($colLetter . $rowNum, $val);
                $col++;
            }
            $lastColIndex = count($headers);
            $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColIndex);
            $lastCell = $lastColLetter . $rowNum;
            if (!empty($created) && strtotime($created) !== false) {
                $dt = new DateTime($created);
                $sheet->setCellValue($lastCell, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($dt));
                $sheet->getStyle($lastCell)->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm:ss');
            } else {
                $sheet->setCellValue($lastCell, $created);
            }
            $rowNum++;
        }
        $highestColumn = $sheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($i=1;$i<=$highestColumnIndex;$i++){
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }
        $sheet->freezePane('A2');
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit();

    } catch (Exception $e) {
        header('HTTP/1.1 500 Internal Server Error');
        echo 'Export failed: ' . htmlspecialchars($e->getMessage());
        exit();
    }
}

// Delete handler (safeguard role)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $role = $_POST['role'] ?? '';
    if ($user_id > 0 && in_array($role, ['student','teacher'])) {
        try {
            $del = $pdo->prepare("DELETE FROM `users` WHERE `id` = ? AND `role` = ?");
            $del->execute([$user_id, $role]);
            $_SESSION['success'] = ucfirst($role) . " berhasil dihapus.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Permintaan tidak valid.";
    }
    $active = isset($_POST['active_tab']) ? $_POST['active_tab'] : 'students';
    header('Location: manage_users.php?tab=' . urlencode($active));
    exit();
}

/* tab control */
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'students';

/* STUDENTS query + pagination (explicit columns, escape `class`) */
$page_student = max(1, intval($_GET['page_student'] ?? 1));
$perPageStudent = 10;
$offsetStudent = ($page_student - 1) * $perPageStudent;
$search_student = trim($_GET['search_student'] ?? '');
$classFilter = trim($_GET['class'] ?? '');

$params = [];
$sql_students = "SELECT SQL_CALC_FOUND_ROWS `id`,`nis`,`full_name`,`username`,`email`,`class`,`role`,`created_at`
                 FROM `users` WHERE `role` = 'student' ";
if ($classFilter !== '') { $sql_students .= " AND `class` = ?"; $params[] = $classFilter; }
if ($search_student !== '') {
    $sql_students .= " AND (`full_name` LIKE ? OR `nis` LIKE ? OR `username` LIKE ? OR `email` LIKE ?)";
    $s = "%{$search_student}%";
    $params = array_merge($params, [$s,$s,$s,$s]);
}
$sql_students .= " ORDER BY `class`, `full_name` LIMIT :offset, :limit";
$stmt = $pdo->prepare($sql_students);
$bindIdx = 1;
foreach ($params as $p) { $stmt->bindValue($bindIdx++, $p); }
$stmt->bindValue(':offset', (int)$offsetStudent, PDO::PARAM_INT);
$stmt->bindValue(':limit', (int)$perPageStudent, PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPagesStudent = max(1, ceil($totalStudents / $perPageStudent));

/* TEACHERS query + pagination (explicit columns) */
$page_teacher = max(1, intval($_GET['page_teacher'] ?? 1));
$perPageTeacher = 10;
$offsetTeacher = ($page_teacher - 1) * $perPageTeacher;
$search_teacher = trim($_GET['search_teacher'] ?? '');

$paramsT = [];
$sql_teachers = "SELECT SQL_CALC_FOUND_ROWS `id`, COALESCE(`nip`,'') AS nip, COALESCE(`nuptk`,'') AS nuptk, `full_name`, `username`, `email`, `role`, `created_at`
                 FROM `users` WHERE `role` = 'teacher' ";
if ($search_teacher !== '') {
    $sql_teachers .= " AND (`full_name` LIKE ? OR `username` LIKE ? OR `email` LIKE ? OR `nip` LIKE ? OR `nuptk` LIKE ?)";
    $st = "%{$search_teacher}%";
    $paramsT = [$st,$st,$st,$st,$st];
}
$sql_teachers .= " ORDER BY `full_name` LIMIT :offset, :limit";
$stmtT = $pdo->prepare($sql_teachers);
$bindIdx = 1;
foreach ($paramsT as $p) { $stmtT->bindValue($bindIdx++, $p); }
$stmtT->bindValue(':offset', (int)$offsetTeacher, PDO::PARAM_INT);
$stmtT->bindValue(':limit', (int)$perPageTeacher, PDO::PARAM_INT);
$stmtT->execute();
$teachers = $stmtT->fetchAll(PDO::FETCH_ASSOC);
$totalTeachers = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$totalPagesTeacher = max(1, ceil($totalTeachers / $perPageTeacher));

/* classes list for filter */
$classes = $pdo->query("SELECT DISTINCT `class` FROM `users` WHERE `role`='student' AND `class` IS NOT NULL ORDER BY `class`")->fetchAll(PDO::FETCH_COLUMN);

require_once '../includes/header.php';
?>


<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Admin - Kelola Siswa & Guru</title>

<!-- Bootstrap & icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
:root{
  --bg: #f4f7fb;
  --card: #ffffff;
  --accent: #4e73df;
  --muted: #6c757d;
  --danger: #e74a3b;
  --success: #1cc88a;
}
*{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial;}
body{background:var(--bg); color:#222;}
.container-fluid.custom{max-width:1200px; margin:28px auto; padding:0 16px;}
.header { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:18px; }
.header h2 { margin:0; font-weight:700; font-size:1.25rem; color:#111; }
.header .sub { color:var(--muted); font-size:0.95rem; }

/* card / table */
.card-modern{background:var(--card); border-radius:12px; padding:0; box-shadow:0 6px 22px rgba(38,50,80,0.06); border:1px solid rgba(0,0,0,0.03);}
.card-head{padding:16px 18px; border-bottom:1px solid #f1f3f6; display:flex; align-items:center; justify-content:space-between;}
.card-body{padding:14px 18px;}
.table-modern { border-collapse: collapse; width:100%; }
.table-modern thead th { background:#fbfdff; font-weight:600; color:#444; border-bottom:1px solid #f1f3f6; padding:12px 10px; text-align:left; }
.table-modern td { padding:10px 10px; vertical-align:middle; border-bottom:1px solid #f7f9fb; }
.table-modern tr:hover td { background:#fbfcff; }

/* form filters */
.filter-row { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; }
.form-compact .form-label{font-size:0.85rem; color:var(--muted); margin-bottom:6px;}
.form-compact .form-control, .form-compact .form-select { padding:10px 12px; border-radius:8px; }

/* buttons */
.btn-primary { background: linear-gradient(135deg,#5a8df6,#2d6cdf); border:0; box-shadow:none; color:#fff; }
.btn-danger { background:linear-gradient(135deg,#ff6b6b,#e74a3b); border:0; color:#fff; }

/* badges */
.badge-role { padding:6px 10px; border-radius:999px; font-weight:600; font-size:.8rem; }
.badge-student { background:linear-gradient(135deg,#28c27f,#14a56a); color:white; }
.badge-teacher { background:linear-gradient(135deg,#5a8df6,#2d6cdf); color:white; }

/* smaller badges inside table for better fit */
.table-modern .badge-role { font-size:0.75rem; padding:.25rem .5rem; }
.table-modern td div { line-height:1; }

/* pagination */
.pagination { margin:0; }

/* export button */
.btn-export { background:transparent; border:1px dashed rgba(0,0,0,0.06); padding:8px 12px; border-radius:8px; color:var(--accent); font-weight:600; }

/* modal tweaks */
.modal .modal-header { border-bottom:1px solid #eef2f6; }
.modal .modal-footer { border-top:1px solid #eef2f6; }

/* responsive tweaks */
@media (max-width: 768px) {
  .filter-row { flex-direction:column; align-items:stretch; }
  .card-head { flex-direction:column; gap:8px; align-items:flex-start; }
}
</style>
</head>
<body>
<div class="container-fluid custom">

  <div class="header">
    <div>
      <h2><i class="fas fa-users me-2" style="color:var(--accent)"></i> Kelola Siswa & Guru</h2>
      <div class="sub">Kelola akun siswa dan guru — tambah, edit, hapus, dan cari dengan mudah.</div>
    </div>
    <div>
      <a href="dashboard.php" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
      <!-- optional global export (not necessary) -->
    </div>
  </div>

  <!-- Notifications -->
  <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>
  <?php if (isset($_SESSION['info'])): ?>
    <div class="alert alert-info alert-dismissible fade show"><?php echo $_SESSION['info']; unset($_SESSION['info']); ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endif; ?>

  <!-- Tabs -->
  <ul class="nav nav-tabs mb-3" id="manageTab" role="tablist">
    <li class="nav-item">
      <button class="nav-link <?= $tab === 'students' ? 'active' : '' ?>" id="students-tab" data-bs-toggle="tab" data-bs-target="#students" type="button" role="tab" aria-controls="students" aria-selected="<?= $tab === 'students' ? 'true' : 'false' ?>">Kelola Siswa</button>
    </li>
    <li class="nav-item">
      <button class="nav-link <?= $tab === 'teachers' ? 'active' : '' ?>" id="teachers-tab" data-bs-toggle="tab" data-bs-target="#teachers" type="button" role="tab" aria-controls="teachers" aria-selected="<?= $tab === 'teachers' ? 'true' : 'false' ?>">Kelola Guru</button>
    </li>
  </ul>

  <div class="tab-content">

    <!-- STUDENTS TAB -->
    <div class="tab-pane fade <?= $tab === 'students' ? 'show active' : '' ?>" id="students" role="tabpanel" aria-labelledby="students-tab">
      <div class="card-modern mb-3">
        <div class="card-head">
          <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
            <div>
              <div style="font-weight:700">Daftar Siswa</div>
              <div class="small-muted">Total: <?= $totalStudents ?></div>
            </div>

            <form method="GET" class="form-compact" style="display:flex;gap:10px;align-items:center">
              <input type="hidden" name="tab" value="students">
              <div>
                <label class="form-label">Cari</label>
                <input type="text" name="search_student" class="form-control" placeholder="Nama, NIS, username, email" value="<?= htmlspecialchars($search_student) ?>">
              </div>
              <div>
                <label class="form-label">Kelas</label>
                <select name="class" class="form-select" onchange="this.form.submit()">
                  <option value="">Semua Kelas</option>
                  <?php foreach ($classes as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $classFilter === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div style="align-self:flex-end; display:flex; gap:8px;">
                <a href="add_student.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Tambah Siswa</a>
                <a href="?export=students<?= ($classFilter? '&class=' . urlencode($classFilter): '') . ($search_student? '&search_student=' . urlencode($search_student) : '') ?>" class="btn btn-export" title="Export Excel siswa"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
              </div>
            </form>
          </div>
        </div>

        <div class="card-body">
          <div class="table-responsive">
            <table class="table-modern" width="100%">
              <thead>
                <tr>
                  <th style="width:4%;">No</th>
                  <th style="width:12%;">NIS</th>
                  <th>Nama Lengkap</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th style="width:10%;">Kelas</th>
                  <th style="width:14%;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($students)): ?>
                  <tr><td colspan="7" class="text-center py-4 muted">Tidak ada siswa</td></tr>
                <?php else: foreach ($students as $i => $s): ?>
                  <tr>
                    <td><?= $offsetStudent + $i + 1 ?></td>
                    <td><?= htmlspecialchars($s['nis'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['full_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['username'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['email'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($s['class'] ?? '-') ?></td>
                    <td>
                      <a href="edit_student.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i> Edit</a>

                      <!-- delete button triggers modal -->
                      <button type="button"
                              class="btn btn-sm btn-danger btn-delete"
                              data-id="<?= $s['id'] ?>"
                              data-role="student"
                              data-name="<?= htmlspecialchars($s['full_name'] ?? '') ?>"
                              data-active-tab="students">
                        <i class="fas fa-trash"></i> Hapus
                      </button>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <?php if ($totalPagesStudent > 1): ?>
          <div class="card-head" style="justify-content:center">
            <nav>
              <ul class="pagination">
                <?php
                  $base = [];
                  if ($search_student !== '') $base[] = 'search_student=' . urlencode($search_student);
                  if ($classFilter !== '') $base[] = 'class=' . urlencode($classFilter);
                  $base[] = 'tab=students';
                  $baseQuery = '&' . implode('&', $base);
                ?>
                <li class="page-item <?= $page_student <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?page_student=<?= $page_student-1 . $baseQuery ?>">&laquo;</a></li>
                <?php for ($p = max(1, $page_student-2); $p <= min($totalPagesStudent, $page_student+2); $p++): ?>
                  <li class="page-item <?= $p === $page_student ? 'active' : '' ?>"><a class="page-link" href="?page_student=<?= $p . $baseQuery ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?= $page_student >= $totalPagesStudent ? 'disabled' : '' ?>"><a class="page-link" href="?page_student=<?= $page_student+1 . $baseQuery ?>">&raquo;</a></li>
              </ul>
            </nav>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- TEACHERS TAB -->
    <div class="tab-pane fade <?= $tab === 'teachers' ? 'show active' : '' ?>" id="teachers" role="tabpanel" aria-labelledby="teachers-tab">
      <div class="card-modern mb-3">
        <div class="card-head">
          <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
            <div>
              <div style="font-weight:700">Daftar Guru</div>
              <div class="small-muted">Total: <?= $totalTeachers ?></div>
            </div>
            <form method="GET" class="form-compact" style="display:flex;gap:10px;align-items:center">
              <input type="hidden" name="tab" value="teachers">
              <div>
                <label class="form-label">Cari</label>
                <input type="text" name="search_teacher" class="form-control" placeholder="Nama, NIP, NUPTK, username, email" value="<?= htmlspecialchars($search_teacher) ?>">
              </div>
              <div style="align-self:flex-end; display:flex; gap:8px;">
                <a href="add_teacher.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Tambah Guru</a>
                <a href="?export=teachers<?= ($search_teacher? '&search_teacher=' . urlencode($search_teacher) : '') ?>" class="btn btn-export" title="Export Excel guru"><i class="fas fa-file-excel me-1"></i> Export Excel</a>
              </div>
            </form>
          </div>
        </div>

        <div class="card-body">
          <div class="table-responsive">
            <table class="table-modern" width="100%">
              <thead>
                <tr>
                  <th style="width:4%;">No</th>
                  <th style="width:18%;">NIP / NUPTK</th>
                  <th>Nama Lengkap</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th style="width:14%;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($teachers)): ?>
                  <tr><td colspan="6" class="text-center py-4 muted">Tidak ada guru</td></tr>
                <?php else: foreach ($teachers as $i => $t): ?>
                  <tr>
                    <td><?= $offsetTeacher + $i + 1 ?></td>

                    <!-- START: Modified NIP / NUPTK column with badges -->
                    <td>
                      <?php if (!empty($t['nip']) || !empty($t['nuptk'])): ?>
                        <?php if (!empty($t['nip'])): ?>
                          <div style="display:flex;align-items:center;gap:0.5rem;">
                            <span style="font-weight:600;"><?= htmlspecialchars($t['nip']) ?></span>
                            <span class="badge badge-role badge-teacher" title="Menggunakan NIP" style="font-size:0.75rem;padding:.25rem .5rem;">NIP</span>
                          </div>
                        <?php endif; ?>

                        <?php if (!empty($t['nuptk'])): ?>
                          <div style="display:flex;align-items:center;gap:0.5rem;margin-top:6px;">
                            <span style="font-weight:600;"><?= htmlspecialchars($t['nuptk']) ?></span>
                            <span class="badge badge-role badge-student" title="Menggunakan NUPTK" style="font-size:0.75rem;padding:.25rem .5rem;">NUPTK</span>
                          </div>
                        <?php endif; ?>
                      <?php else: ?>
                        <span>-</span>
                      <?php endif; ?>
                    </td>
                    <!-- END: Modified NIP / NUPTK column -->

                    <td><?= htmlspecialchars($t['full_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($t['username'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($t['email'] ?? '-') ?></td>
                    <td>
                      <a href="edit_teacher.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i> Edit</a>

                      <!-- delete button triggers modal -->
                      <button type="button"
                              class="btn btn-sm btn-danger btn-delete"
                              data-id="<?= $t['id'] ?>"
                              data-role="teacher"
                              data-name="<?= htmlspecialchars($t['full_name'] ?? '') ?>"
                              data-active-tab="teachers">
                        <i class="fas fa-trash"></i> Hapus
                      </button>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <?php if ($totalPagesTeacher > 1): ?>
          <div class="card-head" style="justify-content:center">
            <nav>
              <ul class="pagination">
                <?php
                  $baseT = [];
                  if ($search_teacher !== '') $baseT[] = 'search_teacher=' . urlencode($search_teacher);
                  $baseT[] = 'tab=teachers';
                  $baseQueryT = '&' . implode('&', $baseT);
                ?>
                <li class="page-item <?= $page_teacher <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?page_teacher=<?= $page_teacher-1 . $baseQueryT ?>">&laquo;</a></li>
                <?php for ($p = max(1, $page_teacher-2); $p <= min($totalPagesTeacher, $page_teacher+2); $p++): ?>
                  <li class="page-item <?= $p === $page_teacher ? 'active' : '' ?>"><a class="page-link" href="?page_teacher=<?= $p . $baseQueryT ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?= $page_teacher >= $totalPagesTeacher ? 'disabled' : '' ?>"><a class="page-link" href="?page_teacher=<?= $page_teacher+1 . $baseQueryT ?>">&raquo;</a></li>
              </ul>
            </nav>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>

</div>

<!-- Delete confirmation modal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" id="deleteForm">
      <input type="hidden" name="user_id" id="modal_user_id" value="">
      <input type="hidden" name="role" id="modal_role" value="">
      <input type="hidden" name="active_tab" id="modal_active_tab" value="">
      <input type="hidden" name="delete_user" value="1">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="confirmDeleteLabel">Konfirmasi Hapus</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <p>Anda akan menghapus <strong id="modal_user_name">pengguna</strong> (<span id="modal_user_role">role</span>).</p>
          <p class="small-muted">Tindakan ini tidak bisa dibatalkan. Pastikan data yang ingin dihapus sudah benar.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Hapus Sekarang</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Modal delete flow
document.addEventListener('DOMContentLoaded', function() {
  const deleteButtons = document.querySelectorAll('.btn-delete');
  const modalEl = document.getElementById('confirmDeleteModal');
  const bsModal = new bootstrap.Modal(modalEl, {});

  deleteButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-id');
      const role = btn.getAttribute('data-role');
      const name = btn.getAttribute('data-name') || '-';
      const activeTab = btn.getAttribute('data-active-tab') || (role === 'teacher' ? 'teachers' : 'students');

      document.getElementById('modal_user_id').value = id;
      document.getElementById('modal_role').value = role;
      document.getElementById('modal_user_name').textContent = name;
      document.getElementById('modal_user_role').textContent = role;
      document.getElementById('modal_active_tab').value = activeTab;

      bsModal.show();
    });
  });

  // Optional: focus on delete button when modal shown
  modalEl.addEventListener('shown.bs.modal', function () {
    modalEl.querySelector('.btn-danger').focus();
  });
});
</script>

<?php require_once '../includes/footer.php'; ?>
</body>
</html>
