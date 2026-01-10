<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
  header('Location: ../login.php');
  exit();
}

// Get statistics
try {
  $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'");
  $teacher_count = (int) $stmt->fetch()['total'];

  $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
  $student_count = (int) $stmt->fetch()['total'];

  $stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
  $course_count = (int) $stmt->fetch()['total'];

  $stmt = $pdo->query("SELECT COUNT(*) as total FROM enrollments");
  $enrollment_count = (int) $stmt->fetch()['total'];
} catch (PDOException $e) {
  $teacher_count = $student_count = $course_count = $enrollment_count = 0;
}

// Get recent activity (combined users and courses)
try {
  $stmt = $pdo->query("
        (SELECT 'user' as type, id, full_name as title, role as subtitle, created_at FROM users ORDER BY created_at DESC LIMIT 5)
        UNION
        (SELECT 'course' as type, c.id, c.course_name as title, u.full_name as subtitle, c.created_at 
         FROM courses c 
         LEFT JOIN teachers t ON c.teacher_id = t.id
         LEFT JOIN users u ON t.user_id = u.id
         ORDER BY c.created_at DESC LIMIT 5)
        ORDER BY created_at DESC
        LIMIT 8
    ");
  $recent_activity = $stmt->fetchAll();
} catch (PDOException $e) {
  $recent_activity = [];
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
    }

    .dashboard-container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 2rem 1rem;
    }

    /* Premium Stats Cards */
    .stat-card {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(255, 255, 255, 0.85));
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 2rem;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.5);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .stat-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
    }

    .stat-card::before {
      content: '';
      position: absolute;
      top: 0;
      right: 0;
      width: 150px;
      height: 150px;
      background: var(--card-color);
      border-radius: 50%;
      opacity: 0.1;
      transform: translate(50%, -50%);
    }

    .stat-icon {
      width: 70px;
      height: 70px;
      border-radius: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 32px;
      color: white;
      margin-bottom: 1rem;
      box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
    }

    .stat-value {
      font-size: 48px;
      font-weight: 900;
      line-height: 1;
      margin-bottom: 0.5rem;
    }

    .stat-label {
      font-size: 14px;
      font-weight: 600;
      color: #718096;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    /* Activity Feed */
    .activity-card {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 20px;
      padding: 2rem;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.5);
    }

    .section-title {
      font-size: 20px;
      font-weight: 800;
      margin-bottom: 1.5rem;
      color: #2d3748;
    }

    .activity-item {
      padding: 1rem;
      border-radius: 12px;
      margin-bottom: 0.5rem;
      transition: all 0.2s;
      cursor: pointer;
    }

    .activity-item:hover {
      background: #f8f9fc;
      transform: translateX(5px);
    }

    .activity-icon {
      width: 45px;
      height: 45px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      flex-shrink: 0;
    }

    .role-badge {
      padding: 4px 10px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
    }

    .role-student {
      background: #dcfce7;
      color: #15803d;
    }

    .role-teacher {
      background: #e0e7ff;
      color: #4338ca;
    }

    .role-admin {
      background: #fee2e2;
      color: #991b1b;
    }

    /* Quick Actions */
    .action-btn {
      background: white;
      border: 2px solid #e3e6f0;
      border-radius: 15px;
      padding: 1.25rem;
      text-align: center;
      transition: all 0.3s;
      text-decoration: none;
      display: block;
      color: #2d3748;
      font-weight: 700;
    }

    .action-btn:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(78, 115, 223, 0.15);
      border-color: #4e73df;
      color: #4e73df;
    }

    .action-icon {
      width: 60px;
      height: 60px;
      border-radius: 15px;
      margin: 0 auto 1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
    }
  </style>
</head>

<body>
  <div class="dashboard-container">
    <!-- Welcome Header -->
    <div class="mb-5 text-center">
      <h1 class="text-white fw-bold mb-2" style="font-size: 42px; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
        Dashboard Admin
      </h1>
      <p class="text-white" style="font-size: 18px; opacity: 0.9;">
        Selamat datang, <?= htmlspecialchars($_SESSION['full_name']) ?>! 👋
      </p>
    </div>

    <!-- Statistics Grid -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="stat-card" style="--card-color: #15803d;">
          <div class="stat-icon" style="background: linear-gradient(135deg, #15803d, #166534);">
            <i class="fas fa-user-graduate"></i>
          </div>
          <div class="stat-value" style="color: #15803d;"><?= $student_count ?></div>
          <div class="stat-label">Total Siswa</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="--card-color: #4338ca;">
          <div class="stat-icon" style="background: linear-gradient(135deg, #4338ca, #3730a3);">
            <i class="fas fa-chalkboard-teacher"></i>
          </div>
          <div class="stat-value" style="color: #4338ca;"><?= $teacher_count ?></div>
          <div class="stat-label">Total Guru</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="--card-color: #d97706;">
          <div class="stat-icon" style="background: linear-gradient(135deg, #d97706, #b45309);">
            <i class="fas fa-book-open"></i>
          </div>
          <div class="stat-value" style="color: #d97706;"><?= $course_count ?></div>
          <div class="stat-label">Pelajaran</div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="--card-color: #2563eb;">
          <div class="stat-icon" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
            <i class="fas fa-users"></i>
          </div>
          <div class="stat-value" style="color: #2563eb;"><?= $enrollment_count ?></div>
          <div class="stat-label">Enrollments</div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <!-- Recent Activity -->
      <div class="col-lg-8">
        <div class="activity-card">
          <div class="section-title">
            <i class="fas fa-clock me-2" style="color: #4e73df;"></i>
            Aktivitas Terbaru
          </div>
          <?php if (empty($recent_activity)): ?>
            <p class="text-muted text-center py-4">Belum ada aktivitas</p>
          <?php else: ?>
            <?php foreach ($recent_activity as $item): ?>
              <div class="activity-item d-flex align-items-center gap-3">
                <?php if ($item['type'] === 'user'): ?>
                  <div class="activity-icon" style="background: #e0e7ff; color: #4338ca;">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="flex-grow-1">
                    <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                    <div class="small text-muted">Pengguna baru ditambahkan</div>
                  </div>
                  <span class="role-badge role-<?= $item['subtitle'] ?>">
                    <?= ucfirst($item['subtitle']) ?>
                  </span>
                <?php else: ?>
                  <div class="activity-icon" style="background: #fef3c7; color: #d97706;">
                    <i class="fas fa-book"></i>
                  </div>
                  <div class="flex-grow-1">
                    <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                    <div class="small text-muted">Guru: <?= htmlspecialchars($item['subtitle'] ?? 'N/A') ?></div>
                  </div>
                <?php endif; ?>
                <small class="text-muted"><?= date('d M', strtotime($item['created_at'])) ?></small>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="col-lg-4">
        <div class="activity-card">
          <div class="section-title">
            <i class="fas fa-bolt me-2" style="color: #f6c23e;"></i>
            Quick Actions
          </div>
          <div class="row g-3">
            <div class="col-6">
              <a href="add_student.php" class="action-btn">
                <div class="action-icon" style="background: #dcfce7; color: #15803d;">
                  <i class="fas fa-user-plus"></i>
                </div>
                <div>Tambah Siswa</div>
              </a>
            </div>
            <div class="col-6">
              <a href="manage_teachers.php" class="action-btn">
                <div class="action-icon" style="background: #e0e7ff; color: #4338ca;">
                  <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div>Kelola Guru</div>
              </a>
            </div>
            <div class="col-6">
              <a href="manage_courses.php" class="action-btn">
                <div class="action-icon" style="background: #fef3c7; color: #d97706;">
                  <i class="fas fa-book"></i>
                </div>
                <div>Pelajaran</div>
              </a>
            </div>
            <div class="col-6">
              <a href="manage_users.php" class="action-btn">
                <div class="action-icon" style="background: #dbeafe; color: #2563eb;">
                  <i class="fas fa-users-cog"></i>
                </div>
                <div>Users</div>
              </a>
            </div>
            <div class="col-6">
              <a href="manage_report_cards.php" class="action-btn">
                <div class="action-icon" style="background: #fce4ec; color: #c2185b;">
                  <i class="fas fa-file-alt"></i>
                </div>
                <div>Raport</div>
              </a>
            </div>
            <div class="col-6">
              <a href="announcements.php" class="action-btn">
                <div class="action-icon" style="background: #fff3e0; color: #e65100;">
                  <i class="fas fa-bullhorn"></i>
                </div>
                <div>Pengumuman</div>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require_once '../includes/footer.php'; ?>
</body>

</html>