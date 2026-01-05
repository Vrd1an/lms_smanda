<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

/* ================= AMBIL ID ================= */
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    $_SESSION['error'] = "ID guru tidak valid.";
    header('Location: manage_users.php?tab=teachers');
    exit();
}

/* ================= AMBIL DATA GURU ================= */
$stmt = $pdo->prepare("
    SELECT 
        u.id, u.full_name, u.username, u.email,
        t.nip, t.nuptk, t.subject_id
    FROM users u
    JOIN teachers t ON t.user_id = u.id
    WHERE u.id = ? AND u.role = 'teacher'
    LIMIT 1
");
$stmt->execute([$id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    $_SESSION['error'] = "Data guru tidak ditemukan.";
    header('Location: manage_users.php?tab=teachers');
    exit();
}

/* ================= IDENTITAS AKTIF ================= */
$idType = $teacher['nip'] !== null ? 'nip' : 'nuptk';

/* ================= DATA MAPEL ================= */
$subjects = $pdo->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

/* ================= SUBMIT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_type = $_POST['id_type'] ?? '';
    $nip = trim($_POST['nip'] ?? '');
    $nuptk = trim($_POST['nuptk'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $subject = (int) ($_POST['subject_id'] ?? 0);

    /* ===== VALIDASI ===== */
    if (!in_array($id_type, ['nip', 'nuptk'])) {
        $errors[] = "Jenis identitas wajib dipilih.";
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
    if ($email === '')
        $errors[] = "Email wajib diisi.";

    if ($email && !str_ends_with($email, '@guru.sd.belajar.id')) {
        $errors[] = "Email harus menggunakan domain @guru.sd.belajar.id.";
    }

    if ($password !== '' && strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    }

    if ($subject <= 0) {
        $errors[] = "Mata pelajaran wajib dipilih.";
    }

    /* ===== CEK UNIK ===== */
    if (!$errors) {
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $cek->execute([$username, $id]);
        if ($cek->fetch())
            $errors[] = "Username sudah digunakan.";

        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $cek->execute([$email, $id]);
        if ($cek->fetch())
            $errors[] = "Email sudah digunakan.";

        if ($id_type === 'nip') {
            $cek = $pdo->prepare("SELECT id FROM teachers WHERE nip = ? AND user_id != ?");
            $cek->execute([$nip, $id]);
            if ($cek->fetch())
                $errors[] = "NIP sudah terdaftar.";
        }

        if ($id_type === 'nuptk') {
            $cek = $pdo->prepare("SELECT id FROM teachers WHERE nuptk = ? AND user_id != ?");
            $cek->execute([$nuptk, $id]);
            if ($cek->fetch())
                $errors[] = "NUPTK sudah terdaftar.";
        }
    }

    /* ===== SIMPAN ===== */
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $sql = "UPDATE users SET full_name=?, username=?, email=?";
            $params = [$full_name, $username, $email];

            if ($password !== '') {
                $sql .= ", password=?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= " WHERE id=?";
            $params[] = $id;
            $pdo->prepare($sql)->execute($params);

            $pdo->prepare("
                UPDATE teachers SET
                    nip = ?, nuptk = ?, subject_id = ?
                WHERE user_id = ?
            ")->execute([
                        $id_type === 'nip' ? $nip : null,
                        $id_type === 'nuptk' ? $nuptk : null,
                        $subject,
                        $id
                    ]);

            $pdo->commit();
            $_SESSION['success'] = "Data guru berhasil diperbarui.";
            header('Location: manage_users.php?tab=teachers');
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Gagal menyimpan data.";
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Guru</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            font-family: Poppins
        }

        body {
            background: #f4f7fb
        }

        .container {
            max-width: 900px;
            margin: 30px auto
        }

        .card {
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(0, 0, 0, .06)
        }
    </style>
</head>

<body>
    <div class="container">

        <h3 class="mb-3">Edit Guru</h3>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card p-4">
            <form method="post">

                <input type="hidden" name="id_type" id="id_type" value="<?= $idType ?>">

                <div class="mb-3">
                    <label class="form-label">Jenis Identitas *</label><br>
                    <input type="radio" name="id_choice" value="nip" <?= $idType === 'nip' ? 'checked' : '' ?>> NIP
                    <input type="radio" name="id_choice" value="nuptk" class="ms-3" <?= $idType === 'nuptk' ? 'checked' : '' ?>> NUPTK
                </div>

                <div class="mb-3 <?= $idType === 'nip' ? '' : 'd-none' ?>" id="nipField">
                    <label class="form-label">NIP *</label>
                    <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($teacher['nip']) ?>">
                </div>

                <div class="mb-3 <?= $idType === 'nuptk' ? '' : 'd-none' ?>" id="nuptkField">
                    <label class="form-label">NUPTK *</label>
                    <input type="text" name="nuptk" class="form-control"
                        value="<?= htmlspecialchars($teacher['nuptk']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="full_name" class="form-control"
                        value="<?= htmlspecialchars($teacher['full_name']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control"
                        value="<?= htmlspecialchars($teacher['username']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password (opsional)</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($teacher['email']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Mata Pelajaran *</label>
                    <select name="subject_id" class="form-select">
                        <option value="">-- Pilih --</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= $teacher['subject_id'] == $s['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button class="btn btn-primary">Simpan Perubahan</button>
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
                    nipField.classList.remove('d-none');
                    nuptkField.classList.add('d-none');
                    idType.value = 'nip';
                } else {
                    nuptkField.classList.remove('d-none');
                    nipField.classList.add('d-none');
                    idType.value = 'nuptk';
                }
            });
        });
    </script>

</body>

</html>