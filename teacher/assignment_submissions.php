<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$assignment_id = (int) ($_GET['id'] ?? 0);

/* ===== ambil tugas ===== */
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name
    FROM assignments a
    JOIN courses c ON c.id=a.course_id
    WHERE a.id=?
");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch();

if (!$assignment) {
    die("Tugas tidak ditemukan");
}

/* ===== ambil submissions ===== */
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name
    FROM submissions s
    JOIN users u ON u.id=s.student_id
    WHERE s.assignment_id=?
    ORDER BY s.submitted_at DESC
");
$stmt->execute([$assignment_id]);
$subs = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Pengumpulan Tugas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        <?php /* mengikuti style course_detail */ ?> 
        .meeting-card {
            background: white;
            border-radius: 12px;
            border: 1px solid #e0e6ed;
            box-shadow: 0 6px 20px rgba(0, 0, 0, .08);
        }
    </style>

</head>

<body>

<div class="container py-4">

    <!-- ===== DETAIL TUGAS ===== -->
    <div class="meeting-card p-3 mb-3">

        <h4>
            <i class="fas fa-tasks text-warning me-2"></i>
            <?= htmlspecialchars($assignment['title']) ?>
        </h4>

        <p class="mb-1"><?= htmlspecialchars($assignment['course_name']) ?></p>

        <?php if (!empty($assignment['description'])): ?>
            <p class="text-muted"><?= htmlspecialchars($assignment['description']) ?></p>
        <?php endif; ?>

        <?php if (!empty($assignment['file_path'])): ?>
        
            <!-- TOMBOL DOWNLOAD SAJA -->
            <a href="<?= htmlspecialchars($assignment['file_path']) ?>"
               download
               class="btn btn-outline-primary mt-2">
                <i class="fas fa-download me-1"></i>
                Download File Tugas
            </a>

        <?php else: ?>
            <div class="text-muted small">Tidak ada file tugas yang diunggah.</div>
        <?php endif; ?>

    </div>

    <!-- ===== DAFTAR PENGUMPULAN SISWA ===== -->
    <div class="meeting-card p-3">

        <h5 class="mb-3">
            <i class="fas fa-users me-2"></i>
            Daftar Pengumpulan
        </h5>

        <?php if ($subs): ?>

            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Tanggal</th>
                        <th>File</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($subs as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                        <td><?= date('d M Y H:i', strtotime($s['submitted_at'])) ?></td>

                        <td>

                            <?php if (!empty($s['file_path'])): ?>

                                <div class="fw-bold mb-1">
                                    <i class="fas fa-file me-1 text-secondary"></i>
                                    <?= basename($s['file_path']) ?>
                                </div>

                                <!-- TOMBOL DOWNLOAD SAJA -->
                                <a href="<?= htmlspecialchars($s['file_path']) ?>"
                                   download
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-download me-1"></i>
                                    Download
                                </a>

                            <?php else: ?>
                                <span class="text-muted">Belum ada file yang dikumpulkan</span>
                            <?php endif; ?>

                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>

            </table>

        <?php else: ?>

            <div class="alert alert-info">
                Belum ada siswa yang mengumpulkan tugas ini.
            </div>

        <?php endif; ?>

        <a href="javascript:history.back()" class="btn btn-secondary mt-2">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
</body>
</html>
