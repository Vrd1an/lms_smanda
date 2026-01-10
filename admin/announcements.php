<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/AnnouncementHelper.php';

if (!isAdmin()) {
    header('Location: ../login.php');
    exit();
}

AnnouncementHelper::init($pdo);

$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Handle create/update/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_announcement'])) {
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'type' => $_POST['type'] ?? 'General',
            'target_audience' => $_POST['target_audience'] ?? 'All',
            'target_class' => !empty($_POST['target_class']) ? $_POST['target_class'] : null,
            'target_course_id' => !empty($_POST['target_course_id']) ? (int)$_POST['target_course_id'] : null,
            'is_pinned' => isset($_POST['is_pinned']) ? 1 : 0,
            'is_urgent' => isset($_POST['is_urgent']) ? 1 : 0,
            'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null,
            'created_by' => $_SESSION['user_id']
        ];

        if (!empty($data['title']) && !empty($data['content'])) {
            try {
                AnnouncementHelper::createAnnouncement($data);
                $_SESSION['success'] = "Pengumuman berhasil dibuat!";
            } catch (Exception $e) {
                $_SESSION['error'] = "Gagal membuat pengumuman: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "Judul dan konten wajib diisi!";
        }
        header('Location: announcements.php');
        exit();
    }

    if (isset($_POST['delete_announcement'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            try {
                AnnouncementHelper::deleteAnnouncement($id);
                $_SESSION['success'] = "Pengumuman berhasil dihapus!";
            } catch (Exception $e) {
                $_SESSION['error'] = "Gagal menghapus pengumuman: " . $e->getMessage();
            }
        }
        header('Location: announcements.php');
        exit();
    }
}

// Get all announcements
$announcements = AnnouncementHelper::getAnnouncementsForUser($_SESSION['user_id'], 'admin', ['limit' => 100]);

// Get courses for dropdown
$stmt = $pdo->query("SELECT id, course_name FROM courses ORDER BY course_name");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kelola Pengumuman</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f7fb;
            font-family: 'Poppins', sans-serif;
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06);
            border: none;
        }

        .announcement-card {
            border-left: 4px solid #4e73df;
            margin-bottom: 15px;
            transition: all 0.3s;
        }

        .announcement-card.urgent {
            border-left-color: #dc3545;
            background: #fff5f5;
        }

        .announcement-card.pinned {
            border-left-color: #ffc107;
        }

        .announcement-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .badge-urgent {
            background: #dc3545;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-pinned {
            background: #ffc107;
            color: #333;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <div class="container mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-bullhorn me-2"></i>Kelola Pengumuman</h2>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Create New Announcement -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Buat Pengumuman Baru</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Judul *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Konten *</label>
                            <textarea name="content" class="form-control" rows="5" required></textarea>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Tipe</label>
                            <select name="type" class="form-select">
                                <option value="General">General</option>
                                <option value="Course">Course</option>
                                <option value="Class">Class</option>
                                <option value="Event">Event</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Target Audience</label>
                            <select name="target_audience" class="form-select" id="target_audience">
                                <option value="All">Semua</option>
                                <option value="Students">Siswa</option>
                                <option value="Teachers">Guru</option>
                                <option value="Admins">Admin</option>
                                <option value="Specific_Class">Kelas Tertentu</option>
                                <option value="Specific_Course">Course Tertentu</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3" id="target_class_div" style="display: none;">
                            <label class="form-label">Kelas</label>
                            <input type="text" name="target_class" class="form-control" placeholder="Contoh: X-A">
                        </div>
                        <div class="col-md-3 mb-3" id="target_course_div" style="display: none;">
                            <label class="form-label">Course</label>
                            <select name="target_course_id" class="form-select">
                                <option value="">Pilih Course</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Tanggal Kedaluwarsa (Opsional)</label>
                            <input type="datetime-local" name="expires_at" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_pinned" id="is_pinned">
                                <label class="form-check-label" for="is_pinned">
                                    Pin pengumuman (tampilkan di atas)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_urgent" id="is_urgent">
                                <label class="form-check-label" for="is_urgent">
                                    Tandai sebagai Urgent
                                </label>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" name="create_announcement" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-1"></i> Publish Pengumuman
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- List Announcements -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Daftar Pengumuman</h5>
            </div>
            <div class="card-body">
                <?php if (empty($announcements)): ?>
                    <div class="alert alert-info text-center py-4">
                        <i class="fas fa-info-circle me-2"></i>
                        Belum ada pengumuman
                    </div>
                <?php else: ?>
                    <?php foreach ($announcements as $ann): ?>
                        <div class="card announcement-card <?= $ann['is_urgent'] ? 'urgent' : '' ?> <?= $ann['is_pinned'] ? 'pinned' : '' ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="mb-1">
                                            <?php if ($ann['is_pinned']): ?>
                                                <span class="badge-pinned me-2"><i class="fas fa-thumbtack"></i> Pinned</span>
                                            <?php endif; ?>
                                            <?php if ($ann['is_urgent']): ?>
                                                <span class="badge-urgent me-2"><i class="fas fa-exclamation-circle"></i> Urgent</span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($ann['title']) ?>
                                        </h5>
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i> <?= htmlspecialchars($ann['author_name']) ?>
                                            <i class="fas fa-clock ms-2 me-1"></i> <?= date('d M Y, H:i', strtotime($ann['created_at'])) ?>
                                            <span class="badge bg-secondary ms-2"><?= htmlspecialchars($ann['type']) ?></span>
                                        </small>
                                    </div>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus pengumuman ini?');">
                                        <input type="hidden" name="id" value="<?= $ann['id'] ?>">
                                        <button type="submit" name="delete_announcement" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                                <p class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($ann['content']) ?></p>
                                <?php if ($ann['expires_at']): ?>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar-times me-1"></i>
                                        Kedaluwarsa: <?= date('d M Y, H:i', strtotime($ann['expires_at'])) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('target_audience').addEventListener('change', function() {
            const target = this.value;
            const classDiv = document.getElementById('target_class_div');
            const courseDiv = document.getElementById('target_course_div');
            
            classDiv.style.display = (target === 'Specific_Class') ? 'block' : 'none';
            courseDiv.style.display = (target === 'Specific_Course') ? 'block' : 'none';
        });
    </script>
</body>

</html>
