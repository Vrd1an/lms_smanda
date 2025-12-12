<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$error = null;
$success = null;

// handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // id_type harus 'nip' atau 'nuptk'
    $id_type = trim($_POST['id_type'] ?? '');
    if (!in_array($id_type, ['nip','nuptk'])) {
        $error = "Pilih jenis identitas (NIP atau NUPTK).";
    }

    $nip = isset($_POST['nip']) ? trim($_POST['nip']) : '';
    $nuptk = isset($_POST['nuptk']) ? trim($_POST['nuptk']) : '';
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $role = 'teacher';

    // server-side validation based on selected id_type
    if (!$error) {
        if ($id_type === 'nip') {
            if ($nip === '') {
                $error = "Pilih NIP sebagai jenis ID dan isi NIP.";
            } elseif (!preg_match('/^[0-9\-]{6,20}$/', $nip)) {
                $error = "Format NIP tidak valid. Gunakan angka (opsional tanda '-') minimal 6 karakter.";
            }
            // ensure NUPTK ignored
            $nuptk = '';
        } elseif ($id_type === 'nuptk') {
            if ($nuptk === '') {
                $error = "Pilih NUPTK sebagai jenis ID dan isi NUPTK.";
            } elseif (!preg_match('/^[0-9\-]{6,20}$/', $nuptk)) {
                $error = "Format NUPTK tidak valid. Gunakan angka (opsional tanda '-') minimal 6 karakter.";
            }
            $nip = '';
        }

        if (!$error && $full_name === '') {
            $error = "Nama lengkap wajib diisi.";
        } elseif (!$error && !preg_match('/^[a-zA-Z0-9_\s]{3,80}$/', $full_name)) {
            // allow spaces in full name
            $error = "Nama lengkap mengandung karakter tidak diperbolehkan atau terlalu pendek.";
        } elseif (!$error && !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $error = "Username harus 3-20 karakter dan hanya boleh huruf, angka, underscore.";
        } elseif (!$error && strlen($password_raw) < 8) {
            $error = "Password minimal 8 karakter.";
        } elseif (!$error && substr_compare($email, '@guru.sd.belajar.id', -strlen('@guru.sd.belajar.id')) !== 0) {
            $error = "Email guru harus menggunakan domain @guru.sd.belajar.id.";
        }
    }

    if (!$error) {
        try {
            // check username uniqueness
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = "Username sudah digunakan, pilih yang lain.";
            } else {
                // only check selected id_type for uniqueness
                if ($id_type === 'nip' && $nip !== '') {
                    $stmt2 = $pdo->prepare("SELECT id FROM users WHERE nip = ? LIMIT 1");
                    $stmt2->execute([$nip]);
                    if ($stmt2->fetch()) {
                        $error = "NIP sudah terdaftar.";
                    }
                }
                if (!$error && $id_type === 'nuptk' && $nuptk !== '') {
                    $stmt3 = $pdo->prepare("SELECT id FROM users WHERE nuptk = ? LIMIT 1");
                    $stmt3->execute([$nuptk]);
                    if ($stmt3->fetch()) {
                        $error = "NUPTK sudah terdaftar.";
                    }
                }
            }
        } catch (PDOException $e) {
            $error = "Kesalahan pengecekan data: " . $e->getMessage();
        }
    }

    if (!$error) {
        try {
            $password_hash = password_hash($password_raw, PASSWORD_DEFAULT);
            // simpan null untuk kolom yang tidak dipakai
            $nipToSave = $nip === '' ? null : $nip;
            $nuptkToSave = $nuptk === '' ? null : $nuptk;

            $stmt = $pdo->prepare("INSERT INTO users (nip, nuptk, full_name, username, password, email, role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nipToSave, $nuptkToSave, $full_name, $username, $password_hash, $email, $role]);

            $_SESSION['success'] = "Guru berhasil ditambahkan.";
            header('Location: manage_users.php?tab=teachers');
            exit();
        } catch (PDOException $e) {
            // handle duplicate/other db errors gracefully
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'username') !== false) {
                    $error = "Username sudah terdaftar.";
                } elseif (strpos($e->getMessage(), 'nip') !== false) {
                    $error = "NIP sudah terdaftar.";
                } elseif (strpos($e->getMessage(), 'nuptk') !== false) {
                    $error = "NUPTK sudah terdaftar.";
                } else {
                    $error = "Data duplikat ditemukan: " . $e->getMessage();
                }
            } else {
                $error = "Gagal menambahkan guru: " . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Tambah Guru — Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#f4f7fb;--card:#fff;--accent:#4e73df;--muted:#6c757d}
*{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial;}
body{background:var(--bg);color:#222}
.container{max-width:900px;margin:28px auto;padding:0 16px}
.card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 6px 22px rgba(38,50,80,0.06);border:1px solid rgba(0,0,0,0.03)}
.form-label{font-weight:600;color:#333}
.input-note{font-size:.9rem;color:var(--muted)}
.btn-primary{background:linear-gradient(135deg,#5a8df6,#2d6cdf);border:0;color:#fff}
.text-danger-small{color:#b02a37;font-size:.95rem;margin-top:6px;display:none}
.hidden { display:none; }

/* validation visuals */
.input-error { border-color: #e74a3b !important; box-shadow: 0 0 0 0.12rem rgba(231,74,59,0.12); position: relative; }
.field-msg { color:#b02a37; font-size:.9rem; margin-top:6px; }
.error-badge { position:absolute; right:12px; top:10px; font-size:.9rem; color:#fff; background:#e74a3b; padding:2px 6px; border-radius:999px; box-shadow:0 2px 6px rgba(231,74,59,0.2); }
#validationToast { position: fixed; top: 20px; right: 20px; z-index: 1080; }
</style>
</head>
<body>
<div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <div>
      <h3 style="margin:0"><i class="fas fa-chalkboard-teacher me-2" style="color:var(--accent)"></i> Tambah Guru</h3>
      <div class="input-note">Pilih jenis identitas yang akan dipakai (NIP atau NUPTK), lalu isi field yang muncul.<br>Email wajib menggunakan domain <strong>@guru.sd.belajar.id</strong>.</div>
    </div>
    <div>
      <a href="manage_users.php?tab=teachers" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card">
    <form method="POST" id="addTeacherForm" novalidate>
      <input type="hidden" name="id_type" id="id_type" value="<?= htmlspecialchars($_POST['id_type'] ?? '') ?>">
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Jenis Identitas <span class="text-danger">*</span></label>
          <div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="id_choice" id="choice_nip" value="nip" <?= (($_POST['id_type'] ?? '') === 'nip') ? 'checked' : '' ?>>
              <label class="form-check-label" for="choice_nip">NIP</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="id_choice" id="choice_nuptk" value="nuptk" <?= (($_POST['id_type'] ?? '') === 'nuptk') ? 'checked' : '' ?>>
              <label class="form-check-label" for="choice_nuptk">NUPTK</label>
            </div>
          </div>
        </div>

        <div class="col-md-6 id-field" id="field_nip">
          <label class="form-label">NIP <span class="text-danger">*</span></label>
          <input type="text" name="nip" id="nip" class="form-control" placeholder="Isi NIP" pattern="[0-9\-]{6,20}" value="<?= htmlspecialchars($_POST['nip'] ?? '') ?>" aria-label="NIP">
          <div class="input-note">Contoh: 196512311990031002 atau 19870123-01</div>
        </div>

        <div class="col-md-6 id-field hidden" id="field_nuptk">
          <label class="form-label">NUPTK <span class="text-danger">*</span></label>
          <input type="text" name="nuptk" id="nuptk" class="form-control" placeholder="Isi NUPTK" pattern="[0-9\-]{6,20}" value="<?= htmlspecialchars($_POST['nuptk'] ?? '') ?>" aria-label="NUPTK">
          <div class="input-note">Isi NUPTK jika dipilih.</div>
        </div>

        <div class="col-12">
          <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="full_name" class="form-control" required aria-label="Nama Lengkap" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
        </div>

        <div class="col-md-6">
          <label class="form-label">Username <span class="text-danger">*</span></label>
          <input type="text" name="username" id="username" class="form-control" required pattern="[a-zA-Z0-9_]{3,20}" aria-label="Username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          <div class="input-note">3-20 karakter; huruf, angka, underscore (_) saja.</div>
        </div>

        <div class="col-md-6">
          <label class="form-label">Password <span class="text-danger">*</span></label>
          <input type="password" name="password" id="password" class="form-control" required data-minlength="8" aria-label="Password">
          <div class="input-note">Minimal 8 karakter.</div>
        </div>

        <div class="col-12">
          <label class="form-label">Email (institusi) <span class="text-danger">*</span></label>
          <input type="email" name="email" id="email" class="form-control" required placeholder="nama@guru.sd.belajar.id" aria-label="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          <div class="input-note">Wajib menggunakan domain <strong>@guru.sd.belajar.id</strong>.</div>
          <div id="emailValidation" class="field-msg" style="display:none">Email guru harus berakhiran @guru.sd.belajar.id</div>
        </div>

        <div id="nipNuptkWarning" class="field-msg" style="display:none">Isi field identitas sesuai pilihan (NIP atau NUPTK).</div>

        <div class="col-12 text-end">
          <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Guru</button>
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
  const form = document.getElementById('addTeacherForm');
  const emailInput = document.getElementById('email');
  const emailValidation = document.getElementById('emailValidation');
  const nipInput = document.getElementById('nip');
  const nuptkInput = document.getElementById('nuptk');
  const nipNuptkWarning = document.getElementById('nipNuptkWarning');
  const idTypeHidden = document.getElementById('id_type');

  const fieldNip = document.getElementById('field_nip');
  const fieldNuptk = document.getElementById('field_nuptk');
  const choiceNip = document.getElementById('choice_nip');
  const choiceNuptk = document.getElementById('choice_nuptk');

  function initSelection() {
    const serverSelected = idTypeHidden.value;
    if (serverSelected === 'nuptk') {
      choiceNuptk.checked = true;
      showNuptk();
    } else {
      choiceNip.checked = true;
      showNip();
    }
  }

  function showNip() {
    fieldNip.classList.remove('hidden');
    fieldNuptk.classList.add('hidden');
    nipInput.setAttribute('required','required');
    nuptkInput.removeAttribute('required');
    idTypeHidden.value = 'nip';
    nipNuptkWarning.style.display = 'none';
  }

  function showNuptk() {
    fieldNuptk.classList.remove('hidden');
    fieldNip.classList.add('hidden');
    nuptkInput.setAttribute('required','required');
    nipInput.removeAttribute('required');
    idTypeHidden.value = 'nuptk';
    nipNuptkWarning.style.display = 'none';
  }

  choiceNip.addEventListener('change', function(){ if (this.checked) showNip(); });
  choiceNuptk.addEventListener('change', function(){ if (this.checked) showNuptk(); });

  function validateEmailDomain() {
    if (emailInput.value.trim() === '') {
      emailValidation.style.display = 'none';
      return true;
    }
    if (!emailInput.value.endsWith('@guru.sd.belajar.id')) {
      emailValidation.style.display = 'block'; return false;
    }
    emailValidation.style.display = 'none'; return true;
  }

  function validateField(el) {
    if (!el.offsetParent) return '';
    const val = (el.value || '').trim();
    if (el.required && val === '') return 'Kolom ini wajib diisi.';
    if (el.type === 'email' && val !== '') {
      if (!val.endsWith('@guru.sd.belajar.id')) return 'Email harus berakhiran @guru.sd.belajar.id';
    }
    if (el.pattern && val !== '') {
      try {
        const re = new RegExp('^' + el.pattern + '$');
        if (!re.test(val)) return 'Format nilai tidak sesuai.';
      } catch(e){}
    }
    if (el.type === 'password' && val !== '') {
      const min = parseInt(el.dataset.minlength || el.min || 0,10);
      if (min && val.length < min) return `Minimal ${min} karakter.`;
    }
    return '';
  }

  function runValidation() {
    const fields = Array.from(form.querySelectorAll('input, textarea, select'));
    const errors = [];
    fields.forEach(el => {
      if (el.type === 'submit' || el.type === 'button' || el.disabled) return;
      if (el.type === 'hidden') return;
      if (el.type === 'radio') {
        const radios = form.querySelectorAll(`input[type="radio"][name="${el.name}"]`);
        if (radios && radios.length) {
          if (el !== radios[0]) return;
          if (radios[0].dataset.required === 'true') {
            const checked = Array.from(radios).some(r => r.checked);
            if (!checked) errors.push({el: radios[0], msg: 'Pilih salah satu opsi.'});
          }
          return;
        }
      }
      if (!el.offsetParent) return;
      const msg = validateField(el);
      if (msg) errors.push({el, msg});
    });

    // NIP/NUPTK specific
    const chosen = form.querySelector('input[name="id_choice"]:checked');
    const idType = idTypeHidden.value || (chosen ? chosen.value : null);
    if (!idType) {
      const radioFirst = form.querySelector('input[name="id_choice"]');
      if (radioFirst) errors.push({el: radioFirst, msg: 'Pilih jenis identitas (NIP atau NUPTK).'});
    } else {
      if (idType === 'nip') {
        if (nipInput && nipInput.value.trim() === '') errors.push({el: nipInput, msg: 'NIP wajib diisi.'});
      } else {
        if (nuptkInput && nuptkInput.value.trim() === '') errors.push({el: nuptkInput, msg: 'NUPTK wajib diisi.'});
      }
    }

    return errors;
  }

  function ensureMsg(el) {
    let msg = el.parentElement.querySelector('.field-msg');
    if (!msg) {
      msg = document.createElement('div');
      msg.className = 'field-msg';
      el.parentElement.appendChild(msg);
    }
    return msg;
  }
  function addBadge(el, text) {
    const existing = el.parentElement.querySelector('.error-badge');
    if (existing) existing.remove();
    const badge = document.createElement('div');
    badge.className = 'error-badge';
    badge.innerText = text || '!';
    el.parentElement.style.position = 'relative';
    el.parentElement.appendChild(badge);
  }
  function removeBadge(el) {
    const existing = el.parentElement.querySelector('.error-badge');
    if (existing) existing.remove();
    el.parentElement.style.position = '';
  }

  const toastEl = document.getElementById('validationToast');
  const bsToast = toastEl ? new bootstrap.Toast(toastEl) : null;

  function showErrors(errors) {
    form.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
    form.querySelectorAll('.field-msg').forEach(m => m.remove());
    form.querySelectorAll('.error-badge').forEach(b => b.remove());

    errors.forEach(({el, msg}) => {
      if (el.type === 'radio') {
        const first = form.querySelector(`input[type="radio"][name="${el.name}"]`);
        if (first) {
          const container = first.closest('.col-12') || first.parentElement;
          let msgEl = container.querySelector('.field-msg');
          if (!msgEl) { msgEl = document.createElement('div'); msgEl.className='field-msg'; container.appendChild(msgEl); }
          msgEl.innerText = msg;
        }
        return;
      }
      el.classList.add('input-error');
      const msgEl = ensureMsg(el);
      msgEl.innerText = msg;
      addBadge(el,'!');
    });

    if (bsToast) {
      const toastList = document.getElementById('toastList');
      const toastTitle = document.getElementById('toastTitle');
      toastTitle.innerText = errors.length === 1 ? 'Ada 1 kesalahan' : `Ada ${errors.length} kesalahan`;
      toastList.innerHTML = '';
      errors.slice(0,5).forEach((e, idx) => {
        const label = e.el.getAttribute('aria-label') || e.el.getAttribute('name') || e.el.id || ('Kolom ' + (idx+1));
        const line = document.createElement('div');
        line.innerText = `• ${label}: ${e.msg}`;
        toastList.appendChild(line);
      });
      if (errors.length > 5) {
        const more = document.createElement('div'); more.style.marginTop='6px'; more.innerText = `+${errors.length-5} lagi...`; toastList.appendChild(more);
      }
      toastEl.style.display = 'block';
      bsToast.show();
    }
  }

  form.addEventListener('submit', function (e) {
    const errors = runValidation();
    if (errors.length) {
      e.preventDefault();
      showErrors(errors);
      if (errors[0] && errors[0].el && errors[0].el.focus) try{errors[0].el.focus();}catch(e){}
    }
  });

  form.addEventListener('input', function(ev){
    const t = ev.target; if (!t) return;
    const msg = validateField(t);
    const existingMsg = t.parentElement.querySelector('.field-msg');
    if (!msg) {
      if (existingMsg) existingMsg.remove();
      t.classList.remove('input-error');
      removeBadge(t);
    } else {
      if (existingMsg) existingMsg.innerText = msg;
      else { const m = ensureMsg(t); m.innerText = msg; }
      t.classList.add('input-error');
      addBadge(t,'!');
    }
    if (t.name === 'id_choice') {
      const chosen = form.querySelector('input[name="id_choice"]:checked');
      const hid = form.querySelector('input[name="id_type"]');
      if (hid && chosen) hid.value = chosen.value;
    }
  });

  form.addEventListener('blur', function(ev){
    const t = ev.target; if (!t) return;
    const msg = validateField(t);
    if (msg) { ensureMsg(t).innerText = msg; t.classList.add('input-error'); addBadge(t,'!'); }
    else { const e = t.parentElement.querySelector('.field-msg'); if (e) e.remove(); t.classList.remove('input-error'); removeBadge(t); }
  }, true);

  // init
  initSelection();
  emailInput.addEventListener('input', validateEmailDomain);
  emailInput.addEventListener('blur', validateEmailDomain);
})();
</script>
</body>
</html>
