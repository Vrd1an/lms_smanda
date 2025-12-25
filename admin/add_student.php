<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nis = trim($_POST['nis'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $class = trim($_POST['class'] ?? '');

    /* ========== VALIDASI ========== */
    if ($nis === '')
        $errors[] = "NIS wajib diisi.";
    if ($full_name === '')
        $errors[] = "Nama lengkap wajib diisi.";
    if ($username === '')
        $errors[] = "Username wajib diisi.";
    if ($class === '')
        $errors[] = "Kelas wajib diisi.";

    if ($password === '') {
        $errors[] = "Password wajib diisi.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    }

    /* ========== CEK DATABASE ========== */
    if (empty($errors)) {
        try {
            // username
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $errors[] = "Username sudah digunakan.";
            }

            // nis
            $stmt = $pdo->prepare("SELECT id FROM students WHERE nis = ?");
            $stmt->execute([$nis]);
            if ($stmt->fetch()) {
                $errors[] = "NIS sudah terdaftar.";
            }

            // email (opsional tapi unik)
            if ($email !== '') {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = "Email sudah digunakan.";
                }
            }

        } catch (PDOException $e) {
            $errors[] = "Kesalahan database.";
        }
    }

    /* ========== SIMPAN ========== */
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // users
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, username, password, email, role, created_at)
                VALUES (?, ?, ?, ?, 'student', NOW())
            ");
            $stmt->execute([
                $full_name,
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $email ?: null
            ]);

            $user_id = $pdo->lastInsertId();

            // students
            $stmt = $pdo->prepare("
                INSERT INTO students (user_id, nis, class)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$user_id, $nis, $class]);

            $pdo->commit();

            $_SESSION['success'] = "Siswa berhasil ditambahkan.";
            header('Location: manage_users.php?tab=students');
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
    <title>Tambah Siswa</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: Inter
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

        <h3 class="mb-3">Tambah Siswa</h3>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Data belum lengkap:</strong>
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card p-4">
            <form method="post">

                <div class="mb-3">
                    <label class="form-label">NIS *</label>
                    <input type="text" name="nis" class="form-control"
                        value="<?= htmlspecialchars($_POST['nis'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="full_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Kelas *</label>
                    <input type="text" name="class" class="form-control"
                        value="<?= htmlspecialchars($_POST['class'] ?? '') ?>">
                </div>

                <button class="btn btn-primary">Simpan</button>
                <a href="manage_users.php?tab=students" class="btn btn-secondary">Batal</a>

            </form>
        </div>
    </div>
</body>

</html>