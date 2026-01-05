<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../auth/unauthorized.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Ambil semua tugas yang sudah dinilai
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.title,
            c.course_name,
            s.score,
            s.submitted_at,
            a.due_date
        FROM submissions s
        JOIN assignments a ON s.assignment_id = a.id
        JOIN courses c ON a.course_id = c.id
        WHERE s.student_id = ? AND s.score IS NOT NULL
        ORDER BY s.submitted_at DESC
    ");
    $stmt->execute([$student_id]);
    $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hitung rata-rata
    $stmtAvg = $pdo->prepare("
        SELECT AVG(score) as avg_score 
        FROM submissions 
        WHERE student_id = ? AND score IS NOT NULL
    ");
    $stmtAvg->execute([$student_id]);
    $avg_data = $stmtAvg->fetch();
    $average_score = $avg_data ? round($avg_data['avg_score'], 1) : 0;

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Buku Nilai - Student Dashboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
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
            max-width: 900px;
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

        .stats-summary {
            display: grid;
            grid-template-columns: 1fr;
            margin-bottom: 30px;
        }

        .avg-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
        }

        .avg-score {
            font-size: 48px;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .grade-item {
            background: white;
            border-radius: 15px;
            padding: 20px 25px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-left: 5px solid var(--primary-blue);
            transition: all 0.3s ease;
        }

        .grade-item:hover {
            transform: translateX(5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        .grade-info h5 {
            margin: 0;
            font-weight: 700;
            color: #2d3748;
            font-size: 16px;
        }

        .grade-info p {
            margin: 0;
            font-size: 13px;
            color: #718096;
        }

        .grade-score {
            text-align: right;
        }

        .score-value {
            font-size: 24px;
            font-weight: 800;
            color: #2d3748;
        }

        .score-label {
            font-size: 11px;
            color: #a0aec0;
            text-transform: uppercase;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            background: rgba(255, 255, 255, 0.9);
            padding: 50px;
            border-radius: 20px;
            color: #718096;
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <div class="page-header-styled">
            <h1><i class="fas fa-gem me-2"></i> Pencapaian Nilai</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="stats-summary">
            <div class="avg-card">
                <div class="avg-score"><?= $average_score ?></div>
                <div class="score-label">RATA-RATA NILAI KESELURUHAN</div>
            </div>
        </div>

        <h4 class="mb-4 text-white" style="font-weight: 700;">Riwayat Nilai Terbaru</h4>

        <?php if ($grades): ?>
            <div class="grade-list">
                <?php foreach ($grades as $g): ?>
                    <div class="grade-item">
                        <div class="grade-info">
                            <h5><?= htmlspecialchars($g['title']) ?></h5>
                            <p><i class="fas fa-university me-1"></i> <?= htmlspecialchars($g['course_name']) ?></p>
                            <p><i class="fas fa-clock me-1"></i> Dinilai pada
                                <?= date('d M Y', strtotime($g['submitted_at'])) ?></p>
                        </div>
                        <div class="grade-score">
                            <div class="score-value"><?= $g['score'] ?></div>
                            <div class="score-label">SCORE</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-award fa-3x mb-3" style="opacity: 0.2;"></i>
                <h5>Belum ada nilai terkumpul</h5>
                <p>Terus kerjakan tugasmu dan raih skor tertinggi!</p>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>