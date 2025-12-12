<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['error'] = "ID siswa tidak valid.";
    header('Location: manage_users.php?tab=students');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'student' LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    $_SESSION['error'] = "Siswa tidak ditemukan.";
    header('Location: manage_users.php?tab=students');
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = trim($_POST['nis'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $class = trim($_POST['class'] ?? '');

    if ($nis === '') $error = "NIS wajib diisi.";
    elseif (!preg_match('/^[0-9\-]{3,20}$/', $nis)) $error = "Format NIS tidak valid.";
    elseif ($full_name === '') $error = "Nama lengkap wajib diisi.";
    elseif (!preg_match('/^[a-zA-Z0-9_\s]{3,80}$/', $full_name)) $error = "Nama lengkap tidak valid.";
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) $error = "Username harus 3-20 karakter dan hanya huruf, angka, underscore.";
    elseif ($password_raw !== '' && strlen($password_raw) < 8) $error = "Password minimal 8 karakter jika ingin mengganti.";

    if (!$error) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
            $stmt->execute([$username, $id]);
            if ($stmt->fetch()) $error = "Username sudah digunakan oleh akun lain.";
            else {
                $stmt2 = $pdo->prepare("SELECT id FROM users WHERE nis = ? AND id != ? LIMIT 1");
                $stmt2->execute([$nis, $id]);
                if ($stmt2->fetch()) $error = "NIS sudah terdaftar pada akun lain.";
            }
        } catch (PDOException $e) {
            $error = "Kesalahan pengecekan data: " . $e->getMessage();
        }
    }

    if (!$error) {
        try {
            $fields = "nis = ?, full_name = ?, username = ?, email = ?, class = ?";
            $params = [$nis, $full_name, $username, $email ?: null, $class ?: null];
            if ($password_raw !== '') {
                $hash = password_hash($password_raw, PASSWORD_DEFAULT);
                $fields .= ", password = ?";
                $params[] = $hash;
            }
            $params[] = $id;
            $sql = "UPDATE users SET $fields WHERE id = ? AND role = 'student'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $_SESSION['success'] = "Data siswa berhasil diperbarui.";
            header('Location: manage_users.php?tab=students');
            exit();
        } catch (PDOException $e) {
            $error = "Gagal menyimpan perubahan: " . $e->getMessage();
        }
    }
}

$pref = [];
$pref['nis'] = $_POST['nis'] ?? $user['nis'] ?? '';
$pref['full_name'] = $_POST['full_name'] ?? $user['full_name'] ?? '';
$pref['username'] = $_POST['username'] ?? $user['username'] ?? '';
$pref['email'] = $_POST['email'] ?? $user['email'] ?? '';
$pref['class'] = $_POST['class'] ?? $user['class'] ?? '';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Edit Siswa — Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#f4f7fb;--card:#fff;--accent:#4e73df;--muted:#6c757d}
*{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial;}
body{background:var(--bg);color:#222}
.container{max-width:900px;margin:28px auto;padding:0 16px}
.card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 6px 22px rgba(38,50,80,0.06);border:1px solid rgba(0,0,0,0.03)}
.form-label{font-weight:600}
.input-note{font-size:.9rem;color:var(--muted)}
.btn-primary{background:linear-gradient(135deg,#5a8df6,#2d6cdf);border:0;color:#fff}
.field-msg{color:#b02a37;font-size:.9rem;margin-top:6px}
.input-error{border-color:#e74a3b!important;box-shadow:0 0 0 0.12rem rgba(231,74,59,0.12);position:relative}
.error-badge{position:absolute;right:12px;top:10px;font-size:.9rem;color:#fff;background:#e74a3b;padding:2px 6px;border-radius:999px;box-shadow:0 2px 6px rgba(231,74,59,0.2)}
#validationToast{position:fixed;top:20px;right:20px;z-index:1080}
</style>
</head>
<body>
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <div>
      <h3 style="margin:0"><i class="fas fa-user-graduate me-2" style="color:var(--accent)"></i> Edit Siswa</h3>
      <div class="input-note">Perbarui data siswa. NIS wajib diisi.</div>
    </div>
    <div>
      <a href="manage_users.php?tab=students" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
    </div>
  </div>

  <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="card">
    <form method="POST" id="editStudentForm" novalidate>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">NIS <span class="text-danger">*</span></label>
          <input type="text" name="nis" id="nis" class="form-control" required pattern="[0-9\-]{3,20}" aria-label="NIS" value="<?= htmlspecialchars($pref['nis']) ?>">
        </div>

        <div class="col-md-8">
          <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="full_name" class="form-control" required aria-label="Nama Lengkap" value="<?= htmlspecialchars($pref['full_name']) ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Username <span class="text-danger">*</span></label>
          <input type="text" name="username" id="username" class="form-control" required pattern="[a-zA-Z0-9_]{3,20}" aria-label="Username" value="<?= htmlspecialchars($pref['username']) ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Password (kosongkan jika tidak ingin ganti)</label>
          <input type="password" name="password" id="password" class="form-control" data-minlength="8" aria-label="Password">
          <div class="input-note">Isi jika ingin mengganti password (minimal 8 karakter).</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" id="email" class="form-control" aria-label="Email" value="<?= htmlspecialchars($pref['email']) ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Kelas</label>
          <input type="text" name="class" class="form-control" aria-label="Kelas" value="<?= htmlspecialchars($pref['class']) ?>">
        </div>

        <div class="col-12 text-end">
          <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Toast -->
<div id="validationToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000" style="display:none;">
  <div class="d-flex">
    <div class="toast-body">
      <strong id="toastTitle">Validasi Gagal</strong>
      <div id="toastList" style="margin-top:6px;font-size:.95rem"></div>
    </div>
    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  const form = document.getElementById('editStudentForm');
  if (!form) return;

  function validateField(el) {
    if (!el.offsetParent) return '';
    const val = (el.value||'').trim();
    if (el.required && val === '') return 'Kolom ini wajib diisi.';
    if (el.pattern && val !== '') {
      try { const re = new RegExp('^'+el.pattern+'$'); if (!re.test(val)) return 'Format nilai tidak sesuai.'; } catch(e){}
    }
    if (el.type === 'password' && val !== '') {
      const min = parseInt(el.dataset.minlength||el.min||0,10);
      if (min && val.length < min) return `Minimal ${min} karakter.`;
    }
    return '';
  }

  function ensureMsg(el){ let m = el.parentElement.querySelector('.field-msg'); if (!m){ m=document.createElement('div'); m.className='field-msg'; el.parentElement.appendChild(m);} return m; }
  function addBadge(el){ const existing = el.parentElement.querySelector('.error-badge'); if (existing) existing.remove(); const b=document.createElement('div'); b.className='error-badge'; b.innerText='!'; el.parentElement.style.position='relative'; el.parentElement.appendChild(b); }
  function removeBadge(el){ const existing = el.parentElement.querySelector('.error-badge'); if (existing) existing.remove(); el.parentElement.style.position=''; }

  const toastEl = document.getElementById('validationToast');
  const bsToast = toastEl ? new bootstrap.Toast(toastEl) : null;

  function runValidation() {
    const fields = Array.from(form.querySelectorAll('input, textarea, select'));
    const errors = [];
    fields.forEach(el=>{
      if (el.type==='submit' || el.type==='button' || el.disabled) return;
      if (el.type==='hidden') return;
      if (!el.offsetParent) return;
      const msg = validateField(el);
      if (msg) errors.push({el,msg});
    });
    return errors;
  }

  function showErrors(errors) {
    form.querySelectorAll('.input-error').forEach(e=>e.classList.remove('input-error'));
    form.querySelectorAll('.field-msg').forEach(m=>m.remove());
    form.querySelectorAll('.error-badge').forEach(b=>b.remove());
    errors.forEach(({el,msg})=>{ el.classList.add('input-error'); const m=ensureMsg(el); m.innerText = msg; addBadge(el); });
    if (bsToast) {
      const toastList = document.getElementById('toastList'), toastTitle = document.getElementById('toastTitle');
      toastTitle.innerText = errors.length === 1 ? 'Ada 1 kesalahan' : `Ada ${errors.length} kesalahan`;
      toastList.innerHTML = '';
      errors.slice(0,5).forEach((e,idx)=>{ const label = e.el.getAttribute('aria-label') || e.el.getAttribute('name') || e.el.id || ('Kolom '+(idx+1)); const line=document.createElement('div'); line.innerText = `• ${label}: ${e.msg}`; toastList.appendChild(line);});
      if (errors.length>5){ const more=document.createElement('div'); more.style.marginTop='6px'; more.innerText = `+${errors.length-5} lagi...`; toastList.appendChild(more);}
      toastEl.style.display='block'; bsToast.show();
    }
  }

  form.addEventListener('submit', function(e){
    const errors = runValidation();
    if (errors.length) { e.preventDefault(); showErrors(errors); if (errors[0] && errors[0].el && errors[0].el.focus) try{errors[0].el.focus();}catch(e){} }
  });

  form.addEventListener('input', function(ev){ const t = ev.target; if (!t) return; const msg = validateField(t); const existing = t.parentElement.querySelector('.field-msg'); if (!msg) { if (existing) existing.remove(); t.classList.remove('input-error'); removeBadge(t); } else { if (existing) existing.innerText = msg; else { const m = ensureMsg(t); m.innerText = msg; } t.classList.add('input-error'); addBadge(t); } });
})();
</script>
</body>
</html>
