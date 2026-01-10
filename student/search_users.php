<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$results = [];

if (strlen($search_query) > 0) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.avatar_url, s.class
        FROM users u
        LEFT JOIN students s ON s.user_id = u.id
        WHERE u.role = 'student' 
          AND u.id != ? 
          AND u.full_name LIKE ?
        ORDER BY u.full_name
        LIMIT 20
    ");
    $stmt->execute([$current_user_id, "%$search_query%"]);
    $results = $stmt->fetchAll();
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cari Teman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }
        .container { max-width: 900px; }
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
        .page-header-styled h1 { font-size: 24px; font-weight: 800; margin: 0; color: #2d3748; }
        .search-card { background: white; border-radius: 20px; padding: 2rem; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); border: 1px solid #e3e6f0; }
        .search-wrapper { position: relative; width: 100%; }
        .search-box { width: 100%; padding: 15px 60px 15px 20px; border: 2px solid #e3e6f0; border-radius: 15px; font-size: 16px; }
        .search-box:focus { outline: none; border-color: #4e73df; }
        .btn-search-inline {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: #4e73df;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            cursor: pointer;
        }
        .result-item {
            padding: 1rem;
            border-bottom: 1px solid #f1f3f9;
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            transition: 0.2s;
        }
        .result-item:hover { background: #f8f9fc; padding-left: 1.5rem; }
        .result-item:last-child { border-bottom: none; }
        .result-avatar { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; }
        .result-info { flex: 1; }
        .result-name { font-weight: 700; color: #2d3748; }
        .result-class { font-size: 12px; color: #718096; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="page-header-styled">
            <h1><i class="fas fa-search me-2" style="color: #4e73df;"></i>Cari Teman</h1>
            <a href="dashboard.php" class="btn btn-outline-primary" style="border-radius: 5px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <div class="search-card">
            <form method="GET" class="mb-4">
                <div class="search-wrapper">
                    <input type="text" name="q" class="search-box" placeholder="Ketik nama teman..."
                        value="<?= htmlspecialchars($search_query) ?>" autofocus>
                    <button type="submit" class="btn-search-inline">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>

            <?php if ($search_query && empty($results)): ?>
                    <p class="text-muted text-center py-4">Tidak ada hasil untuk "<?= htmlspecialchars($search_query) ?>"</p>
            <?php elseif (!empty($results)): ?>
                    <div>
                        <?php foreach ($results as $user):
                            $avatar = !empty($user['avatar_url']) ? htmlspecialchars($user['avatar_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=random&color=fff&size=120';
                            $returnUrl = urlencode($_SERVER['REQUEST_URI']);
                            ?>
                                <div class="result-item" 
                                     onclick="window.location.href='view_profile.php?user_id=<?= $user['id'] ?>&return=<?= $returnUrl ?>'">
                                    <img src="<?= $avatar ?>" alt="Avatar" class="result-avatar">
                                    <div class="result-info">
                                        <div class="result-name"><?= htmlspecialchars($user['full_name']) ?></div>
                                        <div class="result-class"><?= htmlspecialchars($user['class'] ?? 'N/A') ?></div>
                                    </div>
                                    <i class="fas fa-chevron-right" style="color: #cbd5e0;"></i>
                                </div>
                        <?php endforeach; ?>
                    </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>