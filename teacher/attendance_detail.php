<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$attendance_id = (int)($_GET['id'] ?? 0);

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

// Hitung statistik
$present_count = 0;
$absent_count = 0;
$total_students = count($students);

foreach ($students as $s) {
    if ($s['attendance_record_id']) {
        $present_count++;
    } else {
        $absent_count++;
    }
}

// Format waktu
    if (!empty($attendance['start_time']) && !empty($attendance['end_time'])) {
        $attendance_time = date('H:i', strtotime($attendance['start_time'])) .
            " - " .
        date('H:i', strtotime($attendance['end_time']));
    } else {
        $attendance_time = 'Tidak ditentukan';
    }

$attendance_date = date('d F Y', strtotime($attendance['attendance_date']));

// Cek status absensi
$now = new DateTime();
$is_active   = (bool)$attendance['is_open'];
$is_upcoming = false;
$is_closed   = !$attendance['is_open'];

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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
    --primary: #2563eb;
    --secondary: #64748b;
    --success: #16a34a;
    --danger: #dc2626;
    --bg: #f8fafc;
    --card: #ffffff;
    --border: #e5e7eb;
    --text: #1f2937;
}

/* RESET RINGAN */
* {
    font-family: 'Poppins', sans-serif;
}

body {
    background: var(--bg);
    color: var(--text);
}

/* HEADER */
.page-header {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
}

.page-header h1 {
    font-size: 1.5rem;
    font-weight: 600;
}

.page-header h2 {
    font-size: 1rem;
    color: var(--secondary);
}

/* BUTTON */
.back-btn {
    background: var(--primary);
    border: none;
    color: #fff;
    border-radius: 8px;
    padding: 0.5rem 1rem;
}

.back-btn:hover {
    opacity: 0.9;
}

/* STATUS */
.status-chip {
    background: #f1f5f9;
    color: var(--text);
    border: 1px solid var(--border);
    font-size: 0.8rem;
}

/* GRID STATISTIK */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
}

.stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1rem;
}

.stat-icon {
    font-size: 1.5rem;
    color: var(--primary);
}

.stat-value {
    font-size: 1.8rem;
    font-weight: 600;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--secondary);
}

/* INFO PANEL */
.info-panel {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1.25rem;
}

.section-title {
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 1rem;
}

/* STUDENT LIST */
.student-list-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
}

.student-list-header {
    background: #f1f5f9;
    padding: 1rem;
    border-bottom: 1px solid var(--border);
}

.student-row {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid var(--border);
}

.student-row:last-child {
    border-bottom: none;
}

.student-avatar {
    width: 40px;
    height: 40px;
    background: var(--primary);
    color: #fff;
    border-radius: 8px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* BADGE ABSENSI */
.attendance-badge {
    padding: 0.35rem 0.75rem;
    border-radius: 6px;
    font-size: 0.75rem;
}

.attendance-badge.hadir {
    background: #dcfce7;
    color: var(--success);
}

.attendance-badge.absen {
    background: #fee2e2;
    color: var(--danger);
}

/* HAPUS ANIMASI BERLEBIHAN */
.student-row,
.stat-card {
    animation: none !important;
    transition: none !important;
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .page-header {
        padding: 1rem;
    }
}

    </style>
</head>
<body>
    <!-- Floating Button -->
   
    <div class="container py-4">
        <!-- Back Button -->
        <a href="course_detail.php?id=<?= $attendance['course_id'] ?>#attendance" 
           class="btn back-btn d-inline-flex align-items-center mb-4">
            <i class="fas fa-arrow-left me-2"></i>
            Kembali ke Kelola Kursus
        </a>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--gradient-success);">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-value"><?= $present_count ?></div>
                <div class="stat-label">Siswa Hadir</div>
                <small class="text-muted"><?= $total_students > 0 ? round(($present_count / $total_students) * 100) : 0 ?>% dari total</small>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--gradient-danger);">
                    <i class="fas fa-user-times"></i>
                </div>
                <div class="stat-value"><?= $absent_count ?></div>
                <div class="stat-label">Belum Absen</div>
                <small class="text-muted"><?= $total_students > 0 ? round(($absent_count / $total_students) * 100) : 0 ?>% dari total</small>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--gradient-primary);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?= $total_students ?></div>
                <div class="stat-label">Total Siswa</div>
                <small class="text-muted">Semua siswa dalam kursus</small>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--gradient-info);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value">
                    <?= $total_students > 0 ? round(($present_count / $total_students) * 100) : 0 ?>%
                </div>
                <div class="stat-label">Tingkat Kehadiran</div>
                <small class="text-muted">Rata-rata kehadiran</small>
            </div>
        </div>

        <!-- Information Panel -->
        <div class="info-panel">
            <h3 class="section-title">
                <i class="fas fa-info-circle me-2"></i>
                Informasi Absensi
            </h3>
            <div class="row">
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-icon" style="background: var(--gradient-primary);">
                            <i class="fas fa-book"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Mata Pelajaran</div>
                            <div class="text-muted"><?= htmlspecialchars($attendance['course_name']) ?></div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon" style="background: var(--gradient-success);">
                            <i class="fas fa-hashtag"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Pertemuan</div>
                            <div class="text-muted">Pertemuan ke-<?= $attendance['meeting_number'] ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-icon" style="background: var(--gradient-warning);">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Tanggal & Waktu</div>
                            <div class="text-muted">
                                <?= $attendance_date ?> • <?= $attendance_time ?>
                            </div>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon" style="background: var(--gradient-info);">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Guru Pengajar</div>
                            <div class="text-muted"><?= htmlspecialchars($teacher['full_name']) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student List -->
        <div class="student-list-card">
            <div class="student-list-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="h4 mb-1">
                            <i class="fas fa-list-check me-2"></i>
                            Daftar Kehadiran Siswa
                        </h3>
                        <p class="text-white-50 mb-0">
                            Total <?= $total_students ?> siswa • 
                            <?= $present_count ?> hadir • 
                            <?= $absent_count ?> belum absen
                        </p>
                    </div>
                    <div class="btn-group">
                        <button class="btn" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Cetak
                        </button>
                    </div>
                </div>
            </div>

            <div class="student-list-body">
    <?php if (empty($students)): ?>
        <div class="text-center py-5">
            <i class="fas fa-user-slash fa-4x text-muted mb-3"></i>
            <h4 class="text-muted">Tidak Ada Siswa</h4>
            <p class="text-muted">Belum ada siswa yang terdaftar dalam kursus ini</p>
        </div>
    <?php else: ?>
        <?php foreach ($students as $i => $s): ?>
            <div class="student-row" style="--i: <?= $i ?>">
                <div class="row align-items-center">
                    <div class="col-1 text-center">
                        <span class="fw-bold text-primary"><?= $i + 1 ?></span>
                    </div>

                    <div class="col-5">
                        <div class="d-flex align-items-center gap-3">
                            <div class="student-avatar">
                                <?= substr($s['full_name'], 0, 1) ?>
                            </div>
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($s['full_name']) ?></div>
                                <small class="text-muted">
                                    <i class="fas fa-school me-1"></i>
                                    Kelas <?= htmlspecialchars($s['class']) ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="col-3">
                        <?php if ($s['attendance_record_id']): ?>
                            <span class="attendance-badge hadir">
                                <i class="fas fa-check-circle me-1"></i>
                                Hadir
                            </span>
                        <?php else: ?>
                            <span class="attendance-badge absen">
                                <i class="fas fa-times-circle me-1"></i>
                                Belum Absen
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
        <!-- Summary Panel -->
        <div class="mt-4">
            <div class="info-panel">
                <h3 class="section-title">
                    <i class="fas fa-chart-bar me-2"></i>
                    Ringkasan Statistik
                </h3>
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold">Tingkat Kehadiran</span>
                                <span class="fw-bold text-success">
                                    <?= $total_students > 0 ? round(($present_count / $total_students) * 100) : 0 ?>%
                                </span>
                            </div>
                            <div class="progress" style="height: 12px; border-radius: 6px;">
                                <div class="progress-bar bg-success" 
                                     style="width: <?= $total_students > 0 ? ($present_count / $total_students) * 100 : 0 ?>%">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-3 rounded" style="background: rgba(16, 185, 129, 0.1);">
                            <div class="h3 mb-2 text-success"><?= $present_count ?></div>
                            <div class="text-muted">Siswa Hadir</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fungsi untuk scroll ke atas
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Inisialisasi saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            // Animasi untuk progress ring
            const progressRing = document.querySelector('.progress-ring-fill');
            if (progressRing) {
                progressRing.style.animation = 'progress 2s ease-out forwards';
            }

            // Add hover effect to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Print styles
            const printStyles = `
                @media print {
                    .floating-btn, .back-btn, .btn-group {
                        display: none !important;
                    }
                    body {
                        background: white !important;
                    }
                    .page-header {
                        background: #6366f1 !important;
                        color: white !important;
                        -webkit-print-color-adjust: exact;
                    }
                    .student-list-card {
                        box-shadow: none !important;
                        border: 1px solid #000000ff !important;
                    }
                }
            `;
            
            const styleSheet = document.createElement("style");
            styleSheet.type = "text/css";
            styleSheet.innerText = printStyles;
            document.head.appendChild(styleSheet);
        });

        // Tambahkan animasi saat scroll
        let observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, { threshold: 0.1 });

        // Observe semua student rows
        document.querySelectorAll('.student-row').forEach(row => {
            observer.observe(row);
        });
    </script>
</body>
</html>