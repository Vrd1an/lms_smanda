<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
  header('Location: ../../login.php');
  exit();
}

/**
 * Simple AJAX endpoints handled in the same file:
 * - ?ajax=recent_submissions       -> returns JSON recent submissions
 * - ?ajax=pending_count            -> returns JSON pending grading count
 *
 * These endpoints do light queries and return JSON for the frontend to poll.
 */
if (isset($_GET['ajax'])) {
  header('Content-Type: application/json; charset=utf-8');
  $which = $_GET['ajax'];

  try {
    if ($which === 'recent_submissions') {
      $stmt = $pdo->prepare("
                SELECT s.id AS submission_id, s.upload_time, s.file_path, s.status,
                       t.id AS task_id, t.title AS task_title, t.deadline,
                       u.id AS user_id, u.full_name, u.class
                FROM submissions s
                LEFT JOIN users u ON u.id = s.user_id
                LEFT JOIN tasks t ON t.id = s.task_id
                ORDER BY s.upload_time DESC
                LIMIT 8
            ");
      $stmt->execute();
      $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
      echo json_encode(['success' => true, 'data' => $rows]);
      exit();
    }

    if ($which === 'pending_count') {
      // pending grading: submitted but no grade record
      $stmt = $pdo->prepare("
                SELECT COUNT(*) AS pending_count
                FROM submissions s
                LEFT JOIN grades g ON g.submission_id = s.id
                WHERE s.status = 'submitted' AND g.id IS NULL
            ");
      $stmt->execute();
      $c = (int) $stmt->fetchColumn();
      echo json_encode(['success' => true, 'data' => ['pending_count' => $c]]);
      exit();
    }

    // fallback
    echo json_encode(['success' => false, 'msg' => 'invalid_ajax']);
    exit();
  } catch (PDOException $e) {
    echo json_encode(['success' => false, 'msg' => 'db_error', 'error' => $e->getMessage()]);
    exit();
  }
}

// Normal page render (server-side initial data)
try {
  $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'");
  $teacher_count = (int) $stmt->fetch()['total'];

  $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
  $student_count = (int) $stmt->fetch()['total'];

  $stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
  $course_count = (int) $stmt->fetch()['total'];
} catch (PDOException $e) {
  // if tables missing, fall back to zeros
  $teacher_count = $student_count = $course_count = 0;
}

// fetch recent users preview (optional)
try {
  $recentUsersStmt = $pdo->query("SELECT id, full_name, role, class, created_at FROM users ORDER BY created_at DESC LIMIT 8");
  $recentUsers = $recentUsersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $recentUsers = [];
}

// server-side fetch for upcoming deadlines and initial recent submissions + pending count
try {
  // upcoming deadlines (7 days)
  $stmt = $pdo->prepare("
        SELECT id, title, deadline, class, type
        FROM tasks
        WHERE DATE(deadline) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY deadline ASC
        LIMIT 6
    ");
  $stmt->execute();
  $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $upcoming = [];
}

try {
  // initial recent submissions (same as AJAX)
  $stmt = $pdo->prepare("
        SELECT s.id AS submission_id, s.upload_time, s.file_path, s.status,
               t.id AS task_id, t.title AS task_title, t.deadline,
               u.id AS user_id, u.full_name, u.class
        FROM submissions s
        LEFT JOIN users u ON u.id = s.user_id
        LEFT JOIN tasks t ON t.id = s.task_id
        ORDER BY s.upload_time DESC
        LIMIT 8
    ");
  $stmt->execute();
  $recentSubmissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $recentSubmissions = [];
}

try {
  $stmt = $pdo->prepare("
        SELECT COUNT(*) AS pending_count
        FROM submissions s
        LEFT JOIN grades g ON g.submission_id = s.id
        WHERE s.status = 'submitted' AND g.id IS NULL
    ");
  $stmt->execute();
  $pendingCount = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
  $pendingCount = 0;
}

require_once '../includes/header.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Admin Dashboard — Sistem LMS</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --bg: #f4f7fb;
      --card: #fff;
      --accent: #4e73df;
      --muted: #6c757d;
    }

    * {
      font-family: Poppins, system-ui, -apple-system, "Segoe UI", Roboto, Arial;
    }

    body {
      background: var(--bg);
      color: #222;
    }

    .container-dashboard {
      max-width: 1200px;
      margin: 28px auto;
      padding: 0 16px;
    }

    .header-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      margin-bottom: 18px;
    }

    .header-title h1 {
      font-size: 1.5rem;
      margin: 0;
      font-weight: 700;
      color: #111;
    }

    .user-welcome {
      font-size: 0.95rem;
      color: var(--muted);
      display: flex;
      gap: 0.6rem;
      align-items: center;
    }

    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 20px;
    }

    .kpi-card {
      background: var(--card);
      border-radius: 12px;
      padding: 18px;
      box-shadow: 0 6px 22px rgba(38, 50, 80, 0.06);
      border: 1px solid rgba(0, 0, 0, 0.03);
      position: relative;
      overflow: hidden;
    }

    .kpi-icon {
      width: 52px;
      height: 52px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.15rem;
      margin-right: 12px
    }

    .kpi-title {
      font-size: 0.85rem;
      color: var(--muted);
      margin: 0
    }

    .kpi-value {
      font-size: 1.6rem;
      font-weight: 700;
      margin-top: 6px
    }

    .card-compact {
      display: flex;
      align-items: center;
      gap: 12px
    }

    .main-grid {
      display: grid;
      grid-template-columns: 1fr 360px;
      gap: 18px;
    }

    @media (max-width:992px) {
      .main-grid {
        grid-template-columns: 1fr;
      }
    }

    .panel {
      background: var(--card);
      border-radius: 12px;
      padding: 16px;
      box-shadow: 0 6px 18px rgba(33, 40, 66, 0.04);
      border: 1px solid rgba(0, 0, 0, 0.03);
    }

    .panel h5 {
      margin: 0 0 12px 0;
      font-weight: 700;
    }

    .table-small td,
    .table-small th {
      padding: 8px 10px;
      vertical-align: middle
    }

    .muted {
      color: var(--muted);
      font-size: 0.9rem;
    }

    .small-muted {
      font-size: 0.85rem;
      color: #98a0aa
    }

    .pending-badge {
      background: linear-gradient(135deg, #ffd8a8, #ffb86b);
      padding: 8px 12px;
      border-radius: 10px;
      font-weight: 700
    }

    .sub-file {
      font-size: 0.85rem;
      color: #3b3b3b
    }

    .link-btn {
      text-decoration: none;
      color: var(--accent);
      font-weight: 600
    }
  </style>
</head>

<body>
  <div class="container-dashboard">
    <div class="header-row">
      <div class="header-title">
        <h1><i class="fas fa-tachometer-alt me-2" style="color:var(--accent)"></i> Admin Dashboard</h1>
        <div class="muted">Sistem LMS — SMAN 2 Cianjur</div>
      </div>
      <div class="user-welcome">
        <div style="text-align:right">
          <div style="font-weight:600">
            <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin') ?></div>
          <div class="muted">Selamat datang — Admin</div>
        </div>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
      <div class="kpi-card card-compact">
        <div class="kpi-icon" style="background:linear-gradient(135deg,#5a8df6,#2d6cdf)"><i
            class="fas fa-chalkboard-teacher"></i></div>
        <div>
          <p class="kpi-title">Total Guru</p>
          <div class="kpi-value"><?= number_format($teacher_count) ?></div>
          <div class="muted" style="margin-top:6px">Guru terdaftar</div>
        </div>
      </div>
      <div class="kpi-card card-compact">
        <div class="kpi-icon" style="background:linear-gradient(135deg,#28c27f,#14a56a)"><i
            class="fas fa-user-graduate"></i></div>
        <div>
          <p class="kpi-title">Total Siswa</p>
          <div class="kpi-value"><?= number_format($student_count) ?></div>
          <div class="muted" style="margin-top:6px">Siswa aktif</div>
        </div>
      </div>
      <div class="kpi-card card-compact">
        <div class="kpi-icon" style="background:linear-gradient(135deg,#f6c23e,#f0a71a)"><i
            class="fas fa-book-open"></i></div>
        <div>
          <p class="kpi-title">Mata Pelajaran</p>
          <div class="kpi-value"><?= number_format($course_count) ?></div>
          <div class="muted" style="margin-top:6px">Course tersedia</div>
        </div>
      </div>
      <div class="kpi-card card-compact">
        <div style="flex:1">
          <p class="kpi-title">Pending Grading</p>
          <div style="display:flex;align-items:center;gap:12px;margin-top:8px">
            <div id="pendingCount" class="pending-badge"><?= number_format($pendingCount) ?></div>
            <div class="muted">Jumlah submission belum dinilai</div>
          </div>
        </div>
        <div style="width:90px;text-align:center"><a href="manage_submissions.php" class="link-btn">Lihat</a></div>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="panel" style="margin-bottom:18px">
      <h5>Aksi Cepat</h5>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-top:8px">
        <a class="link-btn" href="add_student.php"><i class="fas fa-user-plus"></i> Tambah Siswa</a>
        <a class="link-btn" href="add_teacher.php"><i class="fas fa-chalkboard-teacher"></i> Tambah Guru</a>
        <a class="link-btn" href="manage_users.php"><i class="fas fa-users-cog"></i> Kelola Pengguna</a>
        <a class="link-btn" href="manage_courses.php"><i class="fas fa-book"></i> Kelola Mata Pelajaran</a>
        <a class="link-btn" href="../reports/index.php"><i class="fas fa-file-alt"></i> Laporan</a>
        <a class="link-btn" href="settings.php"><i class="fas fa-cog"></i> Pengaturan</a>
      </div>
    </div>

    <!-- Main grid -->
    <div class="main-grid">
      <!-- Left column: Recent Submissions + Recent users -->
      <div>
        <div class="panel mb-3">
          <h5>Recent Submissions</h5>
          <p class="small-muted">8 upload terakhir — klik untuk buka / beri nilai.</p>

          <div id="recentSubmissionsWrap">
            <?php if (empty($recentSubmissions)): ?>
              <div class="muted">Belum ada submission.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-small table-borderless align-middle">
                  <thead>
                    <tr class="text-muted small">
                      <th>#</th>
                      <th>Pengguna</th>
                      <th>Tugas</th>
                      <th>Waktu</th>
                      <th>Status</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="recentSubmissionsTable">
                    <?php foreach ($recentSubmissions as $i => $r): ?>
                      <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($r['full_name'] ?? '-') ?>
                          <div class="small-muted"><?= htmlspecialchars($r['class'] ?? '-') ?></div>
                        </td>
                        <td class="sub-file"><?= htmlspecialchars($r['task_title'] ?? '—') ?></td>
                        <td class="small-muted">
                          <?= htmlspecialchars(date('d M Y H:i', strtotime($r['upload_time'] ?? 'now'))) ?></td>
                        <td class="small-muted"><?= htmlspecialchars(ucfirst($r['status'] ?? '-')) ?></td>
                        <td>
                          <?php if (!empty($r['file_path'])): ?>
                            <a class="link-btn" href="<?= htmlspecialchars($r['file_path']) ?>" target="_blank">Download</a>
                          <?php else: ?>
                            <a class="link-btn"
                              href="manage_submissions.php?submission=<?= urlencode($r['submission_id']) ?>">Lihat</a>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel">
          <h5>Pengguna Terbaru</h5>
          <p class="small-muted">Daftar 8 pengguna terbaru.</p>
          <div class="table-responsive">
            <table class="table table-small table-borderless align-middle">
              <thead>
                <tr class="text-muted small">
                  <th>#</th>
                  <th>Nama</th>
                  <th>Role</th>
                  <th>Kelas</th>
                  <th>Terdaftar</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($recentUsers)): ?>
                  <tr>
                    <td colspan="5" class="text-center muted py-3">Belum ada data terbaru</td>
                  </tr>
                <?php else:
                  foreach ($recentUsers as $i => $ru): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars($ru['full_name']) ?></td>
                      <td><?= htmlspecialchars(ucfirst($ru['role'])) ?></td>
                      <td><?= htmlspecialchars($ru['class'] ?? '-') ?></td>
                      <td class="muted"><?= htmlspecialchars(date('d M Y', strtotime($ru['created_at'] ?? 'now'))) ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right column: Pending & Upcoming -->
      <aside>
        <div class="panel mb-3">
          <h5>Pending Grading</h5>
          <p class="small-muted">Submission yang belum dinilai.</p>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
            <div style="font-size:1.8rem;font-weight:700" id="pendingCountLarge"><?= number_format($pendingCount) ?>
            </div>
            <a class="link-btn" href="manage_submissions.php">Buka daftar</a>
          </div>
        </div>

        <div class="panel mb-3">
          <h5>Upcoming Deadlines (7 hari)</h5>
          <?php if (empty($upcoming)): ?>
            <div class="muted">Tidak ada tenggat terdekat.</div>
          <?php else: ?>
            <ul class="list-unstyled" style="margin:0;padding-left:0">
              <?php foreach ($upcoming as $u): ?>
                <li style="padding:10px 0;border-bottom:1px solid #f1f3f6">
                  <div style="font-weight:600"><?= htmlspecialchars($u['title']) ?></div>
                  <div class="small-muted"><?= htmlspecialchars($u['class'] ?? '-') ?> •
                    <?= htmlspecialchars(date('d M Y H:i', strtotime($u['deadline']))) ?></div>
                  <div style="margin-top:6px"><a class="link-btn"
                      href="manage_tasks.php?task=<?= urlencode($u['id']) ?>">Lihat Tugas</a></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <div class="panel">
          <h5>Tips & Shortcut</h5>
          <ol class="small-muted" style="padding-left:18px;margin:0">
            <li>Lengkapi data guru tanpa NIP/NUPTK.</li>
            <li>Gunakan import CSV untuk menambah banyak siswa sekaligus.</li>
            <li>Periksa pending grading setiap hari agar penilaian tepat waktu.</li>
          </ol>
        </div>
      </aside>
    </div>

    <div style="height:28px"></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    /**
     * Polling for recent submissions & pending count
     * - recent submissions endpoint: dashboard.php?ajax=recent_submissions
     * - pending count endpoint:     dashboard.php?ajax=pending_count
     *
     * Poll interval: 20 seconds (adjust if needed)
     */
    const POLL_INTERVAL = 20000;

    async function fetchRecentSubmissions() {
      try {
        const res = await fetch(window.location.pathname + '?ajax=recent_submissions');
        if (!res.ok) throw new Error('Network error');
        const json = await res.json();
        if (!json.success) return;
        const rows = json.data;
        const tbody = document.getElementById('recentSubmissionsTable');
        if (!tbody) return; // nothing to update
        tbody.innerHTML = '';
        if (!rows || rows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" class="text-center muted py-3">Belum ada submission.</td></tr>';
          return;
        }
        rows.forEach((r, idx) => {
          const tr = document.createElement('tr');
          tr.innerHTML = `
        <td>${idx + 1}</td>
        <td>${escapeHtml(r.full_name || '-')}<div class="small-muted">${escapeHtml(r.class || '-')}</div></td>
        <td class="sub-file">${escapeHtml(r.task_title || '—')}</td>
        <td class="small-muted">${escapeHtml(formatDate(r.upload_time))}</td>
        <td class="small-muted">${escapeHtml(capitalize(r.status || '-'))}</td>
        <td>${r.file_path ? `<a class="link-btn" href="${escapeAttr(r.file_path)}" target="_blank">Download</a>` : `<a class="link-btn" href="manage_submissions.php?submission=${encodeURIComponent(r.submission_id)}">Lihat</a>`}</td>
      `;
          tbody.appendChild(tr);
        });
      } catch (err) {
        console.error('fetchRecentSubmissions error', err);
      }
    }

    async function fetchPendingCount() {
      try {
        const res = await fetch(window.location.pathname + '?ajax=pending_count');
        if (!res.ok) throw new Error('Network error');
        const json = await res.json();
        if (!json.success) return;
        const c = json.data.pending_count || 0;
        document.getElementById('pendingCount').textContent = numberWithCommas(c);
        document.getElementById('pendingCountLarge').textContent = numberWithCommas(c);
      } catch (err) {
        console.error('fetchPendingCount error', err);
      }
    }

    function numberWithCommas(x) { return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ","); }
    function capitalize(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
    function formatDate(dt) { if (!dt) return '-'; try { const d = new Date(dt); return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }); } catch (e) { return dt; } }
    function escapeHtml(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function escapeAttr(s) { return String(s).replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }

    // initial fetch & interval
    fetchRecentSubmissions();
    fetchPendingCount();
    setInterval(fetchRecentSubmissions, POLL_INTERVAL);
    setInterval(fetchPendingCount, POLL_INTERVAL);
  </script>

  <?php require_once '../includes/footer.php'; ?>
</body>

</html>