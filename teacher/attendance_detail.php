<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$attendance_id = (int) ($_GET['id'] ?? 0);

/* ===== HANDLE MANUAL OVERRIDE (TOGGLE) ===== */
if (isset($_POST['toggle_attendance'])) {
    $new_status = (int) $_POST['is_open'];
    $stmt = $pdo->prepare("UPDATE attendances SET is_open = ? WHERE id = ?");
    $stmt->execute([$new_status, $attendance_id]);

    // Jika dibuka kembali setelah waktu berakhir, kita bisa memberikan info log
    // Namun untuk sekarang kita cukup update is_open. 
    // CATATAN: auto_attendance_checker mungkin akan menutupnya kembali jika sudah lewat end_time.
    // Untuk benar-benar "membuka kembali" siswa yang telat, guru disarankan mengubah end_time 
    // tetapi tombol is_open ini berguna untuk penutupan paksa atau pembukaan darurat.

    header("Location: attendance_detail.php?id=$attendance_id&status_updated=1");
    exit();
}

/* ===== HANDLE UPDATE TIME (RE-OPEN SETTINGS) ===== */
if (isset($_POST['update_time'])) {
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $attendance_date = $_POST['attendance_date'];

    $stmt = $pdo->prepare("UPDATE attendances SET start_time = ?, end_time = ?, attendance_date = ?, is_open = 1 WHERE id = ?");
    $stmt->execute([$start_time, $end_time, $attendance_date, $attendance_id]);

    header("Location: attendance_detail.php?id=$attendance_id&time_updated=1");
    exit();
}

/* ===== DATA ABSENSI ===== */
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name, c.teacher_id
    FROM attendances a
    JOIN courses c ON c.id = a.course_id
    WHERE a.id = ?
");
$stmt->execute([$attendance_id]);
$attendance = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attendance) {
    header('Location: courses.php');
    exit();
}

/* ===== DATA GURU ===== */
$stmt = $pdo->prepare("
    SELECT full_name FROM users WHERE id = ?
");
$stmt->execute([$attendance['teacher_id']]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

/* ===== DATA SISWA ===== */
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        s.class,
        ar.id AS attendance_record_id,
        ar.status
    FROM enrollments e
    JOIN users u ON u.id = e.student_id
    JOIN students s ON s.user_id = u.id
    LEFT JOIN attendance_records ar 
        ON ar.student_id = u.id 
        AND ar.attendance_id = ?
    WHERE e.course_id = ?
    ORDER BY u.full_name
");
$stmt->execute([$attendance_id, $attendance['course_id']]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== HITUNG STATISTIK ===== */
$present_count = 0;
foreach ($students as $s) {
    if ($s['attendance_record_id'])
        $present_count++;
}
$total_students = count($students);
$absent_count = $total_students - $present_count;

/* ===== FORMAT TANGGAL WAKTU ===== */
$attendance_date_raw = $attendance['attendance_date'];
$attendance_date = date('d F Y', strtotime($attendance_date_raw));
$attendance_time =
    (!empty($attendance['start_time']) && !empty($attendance['end_time']))
    ? date('H:i', strtotime($attendance['start_time'])) . " - " . date('H:i', strtotime($attendance['end_time']))
    : 'Tidak ditentukan';

/* ===== STATUS ABSENSI KONSISTEN ===== */
$now = new DateTime();
$start_dt = new DateTime($attendance_date_raw . ' ' . $attendance['start_time']);
$end_dt = new DateTime($attendance_date_raw . ' ' . $attendance['end_time']);

$in_time_range = ($now >= $start_dt && $now <= $end_dt);
$is_manually_open = ($attendance['is_open'] == 1);

/* === DEFINISI FINAL ===
   Status tampilan berdasarkan manual override DAN waktu
*/
if ($is_manually_open) {
    if ($in_time_range) {
        $status_text = "Aktif (Sesuai Jadwal)";
        $status_class = "bg-success";
    } else {
        $status_text = "Dibuka Manual (Luar Jadwal)";
        $status_class = "bg-warning text-dark";
    }
} else {
    if ($in_time_range) {
        $status_text = "Ditutup Manual";
        $status_class = "bg-danger";
    } else if ($now < $start_dt) {
        $status_text = "Akan Datang";
        $status_class = "bg-info";
    } else {
        $status_text = "Sudah Berakhir";
        $status_class = "bg-secondary";
    }
}

require_once '../includes/header.php';
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Absensi - <?= htmlspecialchars($attendance['course_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
            --danger-red: #e74a3b;
            --info-blue: #36b9cc;
            --secondary-gray: #858796;
            --light-bg: #f8f9fc;
            --border-color: #e3e6f0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
        }

        .dashboard {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .dashboard-header h1 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: #333;
            margin: 0;
            font-size: 1.8rem;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            border: 1px solid var(--border-color);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon-box {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .bg-blue-soft {
            background: #e0e7ff;
            color: #4e73df;
        }

        .bg-green-soft {
            background: #dcfce7;
            color: #1cc88a;
        }

        .bg-yellow-soft {
            background: #fef3c7;
            color: #f6c23e;
        }

        .attendance-badge {
            padding: 6px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
                padding: 25px;
            }
        }
    </style>
</head>

<body>
    <!-- Floating Button -->

    <div class="dashboard py-4">
        <!-- Header -->
        <div class="dashboard-header">
            <h1><i class="fas fa-signature me-2"></i> Detail Presensi</h1>
            <a href="course_detail.php?id=<?= $attendance['course_id'] ?>#attendance" class="btn btn-outline-primary"
                style="border-radius: 12px; font-weight: 700;">
                <i class="fas fa-chevron-left me-1"></i> Kembali
            </a>

            </a>
        </div>

        <!-- Statistics Grid -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon-box bg-green-soft">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div>
                        <div class="h4 mb-0 fw-bold"><?= $present_count ?></div>
                        <div class="text-muted small fw-bold">Siswa Hadir</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon-box bg-yellow-soft">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div>
                        <div class="h4 mb-0 fw-bold"><?= $absent_count ?></div>
                        <div class="text-muted small fw-bold">Belum Absen</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon-box bg-blue-soft">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="h4 mb-0 fw-bold"><?= $total_students ?></div>
                        <div class="text-muted small fw-bold">Total Siswa</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon-box bg-blue-soft">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <div class="h4 mb-0 fw-bold">
                            <?= $total_students > 0 ? round(($present_count / $total_students) * 100) : 0 ?>%
                        </div>
                        <div class="text-muted small fw-bold">Kehadiran</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Information Panel -->
        <div class="card mb-4">
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h5 class="mb-4" style="color: #2d3748; font-weight: 800;">
                        <i class="fas fa-chart-pie me-2 text-primary"></i>
                        Statistik Presensi
                    </h5>
                    <p class="text-muted mb-0"><?= htmlspecialchars($attendance['course_name']) ?> - Pertemuan
                        ke-<?= $attendance['meeting_number'] ?></p>
                </div>
                <div class="badge <?= $status_class ?> fs-6 px-3 py-2" style="border-radius: 10px;">
                    <i class="fas fa-clock me-2"></i> <?= $status_text ?>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background: #f8f9fc; border: 1px solid var(--border-color);">
                        <div class="mb-3">
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Tanggal & Waktu</label>
                            <span class="fw-bold text-dark"><i class="fas fa-calendar-day me-2 text-primary"></i>
                                <?= $attendance_date ?> • <?= $attendance_time ?></span>
                        </div>
                        <div>
                            <label class="text-muted small fw-bold text-uppercase d-block mb-1">Guru Pengajar</label>
                            <span class="fw-bold text-dark"><i class="fas fa-user-tie me-2 text-primary"></i>
                                <?= htmlspecialchars($teacher['full_name']) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex flex-column gap-2">
                        <form method="POST">
                            <input type="hidden" name="is_open" value="<?= $attendance['is_open'] == 1 ? '0' : '1' ?>">
                            <button type="submit" name="toggle_attendance"
                                class="btn <?= $attendance['is_open'] == 1 ? 'btn-outline-danger' : 'btn-success' ?> w-100 fw-bold py-3 shadow-sm"
                                style="border-radius: 15px;">
                                <i class="fas <?= $attendance['is_open'] == 1 ? 'fa-lock' : 'fa-unlock' ?> me-2"></i>
                                <?= $attendance['is_open'] == 1 ? 'Tutup Absensi Sekarang' : 'Buka Absensi Sekarang' ?>
                            </button>
                        </form>
                        <button type="button" class="btn btn-primary w-100 fw-bold py-3" style="border-radius: 15px;"
                            data-bs-toggle="modal" data-bs-target="#reopenModal">
                            <i class="fas fa-clock-rotate-left me-2"></i> Atur Ulang Waktu (Re-Open)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student List -->
        <div class="card">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div>
                    <h5 class="mb-1" style="color: #2d3748; font-weight: 800;">
                        <i class="fas fa-users me-2 text-primary"></i>
                        Daftar Hadir Siswa
                    </h5>
                    <p class="text-muted small mb-0">Record kehadiran untuk sesi ini</p>
                </div>
                <button class="btn btn-outline-secondary btn-sm fw-bold px-3" style="border-radius: 8px;"
                    onclick="window.print()">
                    <i class="fas fa-print me-2"></i>Cetak Laporan
                </button>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="50" class="text-center">#</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="fas fa-user-slash fa-3x mb-3" style="opacity: 0.2;"></i>
                                    <p>Tidak ada siswa dalam kursus ini.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $i => $s): ?>
                                <tr>
                                    <td class="text-center align-middle fw-bold text-muted"><?= $i + 1 ?></td>
                                    <td class="align-middle">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($s['full_name']) ?></div>
                                    </td>
                                    <td class="align-middle fw-bold text-secondary"><?= htmlspecialchars($s['class']) ?></td>
                                    <td class="text-center align-middle">
                                        <?php if ($s['attendance_record_id']): ?>
                                            <span class="attendance-badge-premium hadir"
                                                style="background: #dcfce7; color: #16a34a;">
                                                <i class="fas fa-check-circle me-1"></i> Hadir
                                            </span>
                                        <?php else: ?>
                                            <span class="attendance-badge-premium absen"
                                                style="background: #fee2e2; color: #dc2626;">
                                                <i class="fas fa-times-circle me-1"></i> Belum Absen
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <!-- RE-OPEN MODAL -->
    <div class="modal fade" id="reopenModal" tabindex="-1" aria-labelledby="reopenModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content"
                style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 15px 40px rgba(0,0,0,0.2);">
                <form method="POST">
                    <div class="modal-header border-0 bg-primary text-white p-4">
                        <h5 class="modal-title fw-bold" id="reopenModalLabel">
                            <i class="fas fa-clock-rotate-left me-2"></i> Atur Ulang Waktu
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-muted mb-4">Gunakan fitur ini jika ada siswa yang telat dan ingin membuka kembali
                            absensi untuk rentang waktu tertentu.</p>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted text-uppercase">Tanggal</label>
                            <input type="date" name="attendance_date" class="form-control form-control-lg"
                                style="border-radius: 12px;" value="<?= $attendance['attendance_date'] ?>" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Jam Mulai</label>
                                <input type="time" name="start_time" class="form-control form-control-lg"
                                    style="border-radius: 12px;" value="<?= $attendance['start_time'] ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold small text-muted text-uppercase">Jam Selesai</label>
                                <input type="time" name="end_time" class="form-control form-control-lg"
                                    style="border-radius: 12px;" value="<?= $attendance['end_time'] ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4">
                        <button type="button" class="btn btn-light fw-bold px-4" style="border-radius: 12px;"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_time" class="btn btn-primary fw-bold px-4"
                            style="border-radius: 12px;">Simpan & Buka</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Add hover effect to stat cards
            const statCards = document.querySelectorAll('.stat-card-premium');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function () {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function () {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Print styles extension
            const printStyles = `
                @media print {
                    .teacher-nav, .btn, .modal {
                        display: none !important;
                    }
                    body {
                        background: white !important;
                    }
                    .premium-card {
                        box-shadow: none !important;
                        border: 1px solid #eee !important;
                    }
                }
            `;

            const styleSheet = document.createElement("style");
            styleSheet.type = "text/css";
            styleSheet.innerText = printStyles;
            document.head.appendChild(styleSheet);
        });
    </script>
</body>

</html>