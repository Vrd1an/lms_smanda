<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$errors = [];

/* ambil daftar mata pelajaran */
$subjects = $pdo->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_type = $_POST['id_type'] ?? '';
    $nip = trim($_POST['nip'] ?? '');
    $nuptk = trim($_POST['nuptk'] ?? '');
    $subject_id = (int) ($_POST['subject_id'] ?? 0);

    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');

    /* ================= VALIDASI ================= */

    if (!in_array($id_type, ['nip', 'nuptk'])) {
        $errors[] = "Pilih jenis identitas (NIP atau NUPTK).";
    }

    if ($id_type === 'nip' && $nip === '') {
        $errors[] = "NIP wajib diisi.";
    }

    if ($id_type === 'nuptk' && $nuptk === '') {
        $errors[] = "NUPTK wajib diisi.";
    }

    if ($full_name === '')
        $errors[] = "Nama lengkap wajib diisi.";
    if ($username === '')
        $errors[] = "Username wajib diisi.";
    if (strlen($password) < 8)
        $errors[] = "Password minimal 8 karakter.";

    if ($email === '') {
        $errors[] = "Email wajib diisi.";
    } elseif (!str_ends_with($email, '@guru.sd.belajar.id')) {
        $errors[] = "Email harus menggunakan domain @guru.sd.belajar.id.";
    }

    if ($subject_id <= 0) {
        $errors[] = "Mata pelajaran wajib dipilih.";
    }

    /* ================= CEK DATABASE ================= */

    if (!$errors) {
        // username & email
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $cek->execute([$username, $email]);
        if ($cek->fetch()) {
            $errors[] = "Username atau email sudah digunakan.";
        }

        // nip / nuptk
        if ($id_type === 'nip') {
            $cek = $pdo->prepare("SELECT id FROM teachers WHERE nip = ?");
            $cek->execute([$nip]);
            if ($cek->fetch())
                $errors[] = "NIP sudah terdaftar.";
        }

        if ($id_type === 'nuptk') {
            $cek = $pdo->prepare("SELECT id FROM teachers WHERE nuptk = ?");
            $cek->execute([$nuptk]);
            if ($cek->fetch())
                $errors[] = "NUPTK sudah terdaftar.";
        }
    }

    /* ================= SIMPAN ================= */

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // users
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, username, password, email, role, created_at)
                VALUES (?, ?, ?, ?, 'teacher', NOW())
            ");
            $stmt->execute([
                $full_name,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $email
            ]);

            $user_id = $pdo->lastInsertId();

            // teachers
            $stmt = $pdo->prepare("
                INSERT INTO teachers (user_id, nip, nuptk, subject_id)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id,
                $id_type === 'nip' ? $nip : null,
                $id_type === 'nuptk' ? $nuptk : null,
                $subject_id
            ]);

            $pdo->commit();

            $_SESSION['success'] = "Guru berhasil ditambahkan.";
            header('Location: manage_users.php?tab=teachers');
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Gagal menyimpan data guru.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Tambah Guru</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #f4f7fb;
            --card: #fff;
            --accent: #4e73df
        }

        * {
            font-family: Inter
        }

        body {
            background: var(--bg)
        }

        .container {
            max-width: 900px;
            margin: 30px auto
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06)
        }

        .btn-primary {
            background: linear-gradient(135deg, #5a8df6, #2d6cdf);
            border: 0
        }

        .hidden {
            display: none
        }
    </style>
</head>

<body>
    <div class="container">
        <h3 class="mb-3">Tambah Guru</h3>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <strong>Periksa kembali data:</strong>
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card p-4">
            <form method="post">

                <input type="hidden" name="id_type" id="id_type">

                <div class="mb-3">
                    <label class="form-label">Jenis Identitas *</label><br>
                    <input type="radio" name="id_choice" value="nip"> NIP
                    <input type="radio" name="id_choice" value="nuptk" class="ms-3"> NUPTK
                </div>

                <div class="mb-3" id="nipField">
                    <label class="form-label">NIP *</label>
                    <input type="number" name="nip" class="form-control">
                </div>

                <div class="mb-3 hidden" id="nuptkField">
                    <label class="form-label">NUPTK *</label>
                    <input type="number" name="nuptk" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="full_name" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" placeholder="nama@guru.sd.belajar.id">
                </div>

                <div class="mb-3">
                    <label class="form-label">Mata Pelajaran *</label>
                    <select name="subject_id" class="form-select">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="btn btn-primary">Simpan</button>
                <a href="manage_users.php?tab=teachers" class="btn btn-secondary">Batal</a>

            </form>
        </div>
    </div>

    <script>
        const nipField = document.getElementById('nipField');
        const nuptkField = document.getElementById('nuptkField');
        const idType = document.getElementById('id_type');

        document.querySelectorAll('input[name="id_choice"]').forEach(r => {
            r.addEventListener('change', () => {
                if (r.value === 'nip') {
                    nipField.classList.remove('hidden');
                    nuptkField.classList.add('hidden');
                    idType.value = 'nip';
                } else {
                    nuptkField.classList.remove('hidden');
                    nipField.classList.add('hidden');
                    idType.value = 'nuptk';
                }
            });
        });
    </script>

</body>

</html>