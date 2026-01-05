<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    $_SESSION['error'] = "ID siswa tidak valid.";
    header('Location: manage_users.php?tab=students');
    exit();
}

// ambil data
$stmt = $pdo->prepare("
    SELECT u.*, s.nis, s.class
    FROM users u
    JOIN students s ON s.user_id = u.id
    WHERE u.id = ? AND u.role = 'student'
");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    $_SESSION['error'] = "Siswa tidak ditemukan.";
    header('Location: manage_users.php?tab=students');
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

    if ($nis === '')
        $errors[] = "NIS wajib diisi.";
    if ($full_name === '')
        $errors[] = "Nama lengkap wajib diisi.";
    if ($username === '')
        $errors[] = "Username wajib diisi.";
    if ($class === '')
        $errors[] = "Kelas wajib diisi.";

    if ($password !== '' && strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    }

    if (empty($errors)) {
        try {
            // cek nis
            $stmt = $pdo->prepare("SELECT id FROM students WHERE nis = ? AND user_id != ?");
            $stmt->execute([$nis, $id]);
            if ($stmt->fetch()) {
                $errors[] = "NIS sudah digunakan siswa lain.";
            }

            // cek username
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $id]);
            if ($stmt->fetch()) {
                $errors[] = "Username sudah digunakan.";
            }

            // cek email
            if ($email !== '') {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    $errors[] = "Email sudah digunakan.";
                }
            }

        } catch (PDOException $e) {
            $errors[] = "Kesalahan database.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // users
            $sql = "UPDATE users SET full_name=?, username=?, email=?";
            $params = [$full_name, $username, $email ?: null];

            if ($password !== '') {
                $sql .= ", password=?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= " WHERE id=?";
            $params[] = $id;

            $pdo->prepare($sql)->execute($params);

            // students
            $pdo->prepare("
                UPDATE students SET nis=?, class=? WHERE user_id=?
            ")->execute([$nis, $class, $id]);

            $pdo->commit();

            $_SESSION['success'] = "Data siswa berhasil diperbarui.";
            header('Location: manage_users.php?tab=students');
            exit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Gagal menyimpan perubahan.";
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Siswa</title>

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

        <h3 class="mb-3">Edit Siswa</h3>

        <?php if (!empty($errors)): ?>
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

                <div class="mb-3">
                    <label class="form-label">NIS *</label>
                    <input type="text" name="nis" class="form-control"
                        value="<?= htmlspecialchars($_POST['nis'] ?? $data['nis']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="full_name" class="form-control"
                        value="<?= htmlspecialchars($_POST['full_name'] ?? $data['full_name']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control"
                        value="<?= htmlspecialchars($_POST['username'] ?? $data['username']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password (kosongkan jika tidak diganti)</label>
                    <input type="password" name="password" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control"
                        value="<?= htmlspecialchars($_POST['email'] ?? $data['email']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Kelas *</label>
                    <input type="text" name="class" class="form-control"
                        value="<?= htmlspecialchars($_POST['class'] ?? $data['class']) ?>">
                </div>

                <button class="btn btn-primary">Simpan Perubahan</button>
                <a href="manage_users.php?tab=students" class="btn btn-secondary">Batal</a>

            </form>
        </div>
    </div>
</body>

</html>