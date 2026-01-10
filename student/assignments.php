<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Get assignments with submission status
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name as course_title, s.id as submission_id, s.score, s.submitted_at 
    FROM assignments a 
    JOIN enrollments e ON a.course_id = e.course_id 
    JOIN courses c ON a.course_id = c.id 
    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = e.student_id 
    WHERE e.student_id = ? 
    ORDER BY a.due_date
");
$stmt->execute([$student_id]);
$assignments = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Log Tugas - Student Dashboard</title>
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
            max-width: 1000px;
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

        .assignment-card {
            background: white;
            border-radius: 20px;
            margin-bottom: 20px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
        }

        .assignment-card:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--primary-blue);
        }

        .assignment-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: #f1f3f9;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .assignment-info {
            flex: 1;
        }

        .assignment-title {
            font-weight: 800;
            font-size: 18px;
            color: #2d3748;
            margin-bottom: 4px;
        }

        .assignment-meta {
            font-size: 13px;
            color: #718096;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .assignment-status {
            text-align: right;
            min-width: 150px;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .status-submitted {
            background: #dcfce7;
            color: #15803d;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        .assignment-score {
            font-weight: 800;
            color: var(--primary-blue);
            font-size: 14px;
        }

        .btn-view {
            background: var(--primary-blue);
            color: white;
            padding: 10px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-view:hover {
            background: #224abe;
            color: white;
            box-shadow: 0 4px 12px rgba(78, 115, 223, 0.3);
        }

        @media (max-width: 768px) {
            .assignment-card {
                flex-direction: column;
                text-align: center;
            }

            .assignment-status {
                text-align: center;
                width: 100%;
                margin-top: 15px;
                border-top: 1px solid #f1f3f9;
                padding-top: 15px;
            }

            .assignment-meta {
                justify-content: center;
            }
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-scroll me-2"></i> Log Tugas</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 12px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                <i class="fas fa-ghost fa-3x text-light mb-3"></i>
                <h4 class="text-secondary">Belum ada tugas untuk Anda</h4>
                <p class="text-muted">Nikmati waktu luang Anda selagi bisa!</p>
            </div>
        <?php else: ?>
            <div class="assignment-list">
                <?php foreach ($assignments as $a):
                    $is_submitted = !empty($a['submission_id']);
                    $is_overdue = !$is_submitted && strtotime($a['due_date']) < time();

                    $status_class = 'status-pending';
                    $status_text = 'Pending';
                    if ($is_submitted) {
                        $status_class = 'status-submitted';
                        $status_text = 'Submitted';
                    } elseif ($is_overdue) {
                        $status_class = 'status-overdue';
                        $status_text = 'Overdue';
                    }
                    ?>
                    <div class="assignment-card">
                        <div class="assignment-icon">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <div class="assignment-info">
                            <div class="assignment-title"><?= htmlspecialchars($a['title']) ?></div>
                            <div class="assignment-meta">
                                <div class="meta-item">
                                    <i class="fas fa-university"></i>
                                    <?= htmlspecialchars($a['course_title'] ?? 'General') ?>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    Deadline: <?= date('d M Y, H:i', strtotime($a['due_date'])) ?>
                                </div>
                            </div>
                        </div>
                        <div class="assignment-status">
                            <div class="status-badge <?= $status_class ?>"><?= $status_text ?></div>
                            <?php if ($is_submitted && $a['score'] !== null): ?>
                                <div class="assignment-score">Nilai: <?= $a['score'] ?>/100</div>
                            <?php endif; ?>
                            <div class="mt-2 text-center">
                                <a href="assignment_detail.php?id=<?= $a['id'] ?>" class="btn-view">
                                    Buka Detail
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>

</html>