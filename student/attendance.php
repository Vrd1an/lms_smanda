<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$user_id = $_SESSION['user_id'];

/* ===== AMBIL ABSENSI AKTIF ===== */
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        c.course_name
    FROM attendances a
    JOIN courses c ON c.id = a.course_id
    JOIN enrollments e ON e.course_id = c.id
    WHERE e.student_id = ?
      AND a.is_open = 1
      AND a.attendance_date = CURDATE()
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$attendances = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== HANDLE ABSEN ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendance_id = (int) $_POST['attendance_id'];

    $stmt = $pdo->prepare("
        SELECT id FROM attendance_records
        WHERE attendance_id = ? AND student_id = ?
    ");
    $stmt->execute([$attendance_id, $user_id]);

    if ($stmt->fetch()) {
        $_SESSION['error'] = "Kamu sudah melakukan absensi.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO attendance_records
            (attendance_id, student_id, status)
            VALUES (?, ?, 'present')
        ");
        $stmt->execute([$attendance_id, $user_id]);
        $_SESSION['success'] = "Absensi berhasil!";
    }

    header("Location: attendance.php");
    exit();
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Absensi Hari Ini - Student Dashboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
            --danger-red: #e74a3b;
            --border-color: #e3e6f0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 800px;
        }

        .page-header-styled {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin-top: 2rem;
        }

        .page-header-styled h1 {
            font-size: 24px;
            font-weight: 800;
            margin: 0;
            color: #2d3748;
        }

        .attendance-premium-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .attendance-premium-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .course-title {
            font-weight: 800;
            font-size: 22px;
            color: #2d3748;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .course-title i {
            color: var(--success-green);
        }

        .meeting-tag {
            display: inline-block;
            background: #f1f3f9;
            color: #4a5568;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .btn-absen {
            background: linear-gradient(135deg, var(--success-green), #14a673);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 15px;
            font-weight: 800;
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(28, 200, 138, 0.3);
        }

        .btn-absen:hover {
            background: linear-gradient(135deg, #14a673, #0f8f61);
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(28, 200, 138, 0.4);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 40px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            color: #718096;
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <div class="page-header-styled">
            <h1><i class="fas fa-calendar-check me-2"></i> Absensi Hari Ini</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 15px; padding: 15px 25px;">
                <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 15px; padding: 15px 25px;">
                <i class="fas fa-exclamation-triangle me-2"></i> <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <?php if ($attendances): ?>
            <div class="row">
                <?php foreach ($attendances as $a): ?>
                    <div class="col-12">
                        <div class="attendance-premium-card">
                            <div class="course-title">
                                <i class="fas fa-graduation-cap"></i>
                                <?= htmlspecialchars($a['course_name']) ?>
                            </div>
                            <div class="meeting-tag">
                                Pertemuan <?= $a['meeting_number'] ?> • <?= date('d M Y', strtotime($a['attendance_date'])) ?>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="attendance_id" value="<?= $a['id'] ?>">
                                <button type="submit" class="btn-absen">
                                    <i class="fas fa-fingerprint"></i> KONFIRMASI KEHADIRAN
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-clock fa-3x mb-4" style="opacity: 0.3;"></i>
                <h3 style="font-weight: 800; color: #2d3748;">Tidak Ada Sesi Aktif</h3>
                <p>Belum ada jadwal absensi yang dibuka oleh guru Anda untuk hari ini.<br>Silakan cek kembali nanti atau
                    hubungi guru bersangkutan.</p>
                <a href="dashboard.php" class="btn btn-primary mt-3" style="border-radius: 12px; padding: 12px 30px;">
                    Cek Menu Lain
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>