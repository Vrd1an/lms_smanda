<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/EmailHelper.php';

// Get current user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT u.*, t.nip, t.nuptk, s.name as subject_name 
    FROM users u
    LEFT JOIN teachers t ON t.user_id = u.id
    LEFT JOIN subjects s ON s.id = t.subject_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "Pengguna tidak ditemukan!";
    header('Location: dashboard.php');
    exit();
}

require_once '../includes/upload_helper.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    if (isset($_POST['delete_avatar'])) {
        try {
            // Remove avatar from DB
            $stmt = $pdo->prepare("UPDATE users SET avatar_url = NULL WHERE id = ?");
            $stmt->execute([$user_id]);

            $_SESSION['avatar_url'] = null; // Clear session
            $_SESSION['success'] = "Foto profil berhasil dihapus!";

            // Refresh execution to show changes immediately
            header("Location: profile.php");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Gagal menghapus foto: " . $e->getMessage();
        }
    }

    // Handle profile update
    if (isset($_POST['update_profile'])) {
        $email = $_POST['email'];

        // Validate required fields
        if (empty($email)) {
            $errors[] = "Email wajib diisi";
        } elseif (!str_ends_with($email, '@guru.sd.belajar.id')) {
            $errors[] = "Email guru harus menggunakan domain @guru.sd.belajar.id";
        }

        // Check if email exists
        if (!empty($email)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch())
                $errors[] = "Email sudah digunakan";
        }

        if (empty($errors)) {
            try {
                // Handle Avatar Upload
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $avatarUrl = uploadToSupabase($_FILES['avatar'], $user_id);
                    if ($avatarUrl) {
                        $stmt = $pdo->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
                        $stmt->execute([$avatarUrl, $user_id]);
                        $_SESSION['avatar_url'] = $avatarUrl; // Update session
                    } else {
                        $errors[] = "Gagal mengupload foto profil (Format: JPG/PNG, Max: 2MB)";
                    }
                }

                if (empty($errors)) {
                    $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                    $stmt->execute([$email, $user_id]);
                    $_SESSION['success'] = "Profil berhasil diperbarui!";

                    // PREPARE DATA FOR EMAIL
                    $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmtUser->execute([$user_id]);
                    $userData = $stmtUser->fetch();

                    // Fetch additional data
                    $stmtTeacher = $pdo->prepare("SELECT nip, nuptk FROM teachers WHERE user_id = ?");
                    $stmtTeacher->execute([$user_id]);
                    $teacherData = $stmtTeacher->fetch();

                    $fullData = array_merge($userData, $teacherData ?: []);

                    // Kirim email konfirmasi update profil
                    EmailHelper::sendProfileUpdateNotification(
                        $email,
                        $fullData['full_name'],
                        'teacher',
                        $user_id
                    );
                }

                // Refresh user data
                $stmt = $pdo->prepare("
                    SELECT u.*, t.nip, t.nuptk, s.name as subject_name 
                    FROM users u
                    LEFT JOIN teachers t ON t.user_id = u.id
                    LEFT JOIN subjects s ON s.id = t.subject_id
                    WHERE u.id = ?
                ");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();

            } catch (PDOException $e) {
                $_SESSION['error'] = "Gagal memperbarui profil: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = implode("<br>", $errors);
        }
    } elseif (isset($_POST['change_password'])) {
        // Handle password change
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Validate password fields
        if (empty($current_password)) {
            $errors[] = "Password saat ini wajib diisi";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "Password saat ini salah";
        }

        if (empty($new_password)) {
            $errors[] = "Password baru wajib diisi";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak cocok";
        }

        if (empty($errors)) {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);

                $_SESSION['success'] = "Password berhasil diubah!";

                // PREPARE DATA FOR EMAIL (With new Password)
                $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmtUser->execute([$user_id]);
                $userData = $stmtUser->fetch();

                $stmtTeacher = $pdo->prepare("SELECT nip, nuptk FROM teachers WHERE user_id = ?");
                $stmtTeacher->execute([$user_id]);
                $teacherData = $stmtTeacher->fetch();
                $fullData = array_merge($userData, $teacherData ?: []);

                // Email notification logic removed for reset
            } catch (PDOException $e) {
                $_SESSION['error'] = "Gagal mengubah password: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = implode("<br>", $errors);
        }
    }

    header("Location: profile.php");
    exit();
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png"
        type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #4e73df;
            --success-green: #1cc88a;
            --warning-yellow: #f6c23e;
            --danger-red: #e74a3b;
            --info-blue: #36b9cc;
            --secondary-gray: #858796;
            --light-bg: #f8f9fc;
            --border-color: #e3e6f0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #333;
        }

        .dashboard {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .dashboard-header h2 {
            color: var(--primary-blue);
            font-weight: 700;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dashboard-header .user-welcome h4 {
            color: #4a5568;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .dashboard-header .user-welcome p {
            color: #718096;
            margin-bottom: 0;
            font-size: 14px;
        }

        .premium-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            height: 100%;
        }

        .profile-picture {
            width: 120px;
            height: 120px;
            border-radius: 30px;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
        }

        .nav-pills {
            background: #f8f9fc;
            padding: 8px;
            border-radius: 14px;
            display: inline-flex;
            gap: 5px;
            margin-bottom: 25px;
        }

        .nav-pills .nav-link {
            border-radius: 10px;
            font-weight: 700;
            color: #718096;
            padding: 10px 20px;
            transition: all 0.3s;
        }

        .nav-pills .nav-link.active {
            background: white !important;
            color: var(--primary-blue) !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .form-label {
            font-weight: 700;
            color: #2d3748;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 12px;
            padding: 12px 18px;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            color: #1a202c;
            font-weight: 500;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: none;
            background: #f8faff;
        }

        /* Badges for Identity */
        .badge-nip {
            background-color: #0d6efd;
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-right: 5px;
        }

        .badge-nuptk {
            background-color: #198754;
            color: white;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-right: 5px;
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard py-4">
        <!-- Profile Header -->
        <div class="dashboard-header">
            <div>
                <h2><i class="fas fa-user-circle"></i> Profil Guru</h2>
                <div class="user-welcome">
                    <h4>Halo, <?= htmlspecialchars($user['full_name']) ?>!</h4>
                    <p>Kelola informasi akun Anda di sini.</p>
                </div>
            </div>
            <a href="dashboard.php" class="btn btn-outline-primary fw-bold">
                <i class="fas fa-arrow-left me-2"></i> Kembali ke Dashboard
            </a>
        </div>

        <!-- Notification Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 15px;">
                <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 15px;">
                <i class="fas fa-exclamation-circle me-2"></i> <?= $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <!-- Profile Summary Card -->
                <div class="premium-card text-center h-100">
                    <?php
                    $displayAvatar = !empty($user['avatar_url'])
                        ? htmlspecialchars($user['avatar_url'])
                        : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=random&color=fff&size=200';
                    ?>
                    <img src="<?= $displayAvatar ?>" alt="Profile" class="profile-picture-premium"
                        style="object-fit: cover; border-radius: 50%;">

                    <h4 class="fw-bold mb-1" style="color: #1a202c;"><?= htmlspecialchars($user['full_name']) ?></h4>
                    <p class="text-primary fw-bold small text-uppercase mb-3" style="letter-spacing: 1px;">
                        <?= htmlspecialchars($user['role']) ?>
                    </p>

                    <?php if (!empty($user['avatar_url'])): ?>
                        <form method="POST" class="mb-4">
                            <button type="submit" name="delete_avatar" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Apakah Anda yakin ingin menghapus foto profil?')">
                                <i class="fas fa-trash-alt me-1"></i> Hapus Foto
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="mb-4"></div>
                    <?php endif; ?>

                    <div class="text-start space-y-3">
                        <div class="p-3 rounded-3 mb-3" style="background: #f1f5f9; border: 1px solid #e2e8f0;">
                            <label class="text-secondary small fw-bold text-uppercase d-block mb-1">Identitas</label>
                            <span class="fw-bold text-dark">
                                <?php if (!empty($user['nip'])): ?>
                                    <span class="badge-nip">NIP</span> <?= htmlspecialchars($user['nip']) ?>
                                <?php elseif (!empty($user['nuptk'])): ?>
                                    <span class="badge-nuptk">NUPTK</span> <?= htmlspecialchars($user['nuptk']) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="p-3 rounded-3 mb-3" style="background: #f1f5f9; border: 1px solid #e2e8f0;">
                            <label class="text-secondary small fw-bold text-uppercase d-block mb-1">Mata
                                Pelajaran</label>
                            <span class="fw-bold text-dark"><i class="fas fa-book me-2 text-primary"></i>
                                <?= htmlspecialchars($user['subject_name'] ?? '-') ?></span>
                        </div>
                        <div class="p-3 rounded-3 mb-3" style="background: #f1f5f9; border: 1px solid #e2e8f0;">
                            <label class="text-secondary small fw-bold text-uppercase d-block mb-1">Email</label>
                            <span class="fw-bold text-dark"><i class="fas fa-envelope me-2 text-primary"></i>
                                <?= htmlspecialchars($user['email'] ?: '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <!-- Profile Edit Card -->
                <div class="premium-card h-100">
                    <ul class="nav nav-pills-premium mb-4" id="profileTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="edit-tab" data-bs-toggle="tab" href="#edit">
                                <i class="fas fa-user-edit me-2"></i> Lihat Profil
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="password-tab" data-bs-toggle="tab" href="#password">
                                <i class="fas fa-key me-2"></i> Keamanan
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Profile Edit Tab -->
                        <div class="tab-pane fade show active" id="edit">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-3 mb-4">
                                    <!-- Upload Avatar Field -->
                                    <div class="col-12">
                                        <label class="form-label-premium">Foto Profil</label>
                                        <input type="file" class="form-control form-control-premium" name="avatar"
                                            accept="image/*">
                                        <div class="form-text text-muted">Format: JPG, PNG, GIF (Max. 2MB)</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label-premium">Nama Lengkap</label>
                                        <input type="text" class="form-control form-control-premium bg-light"
                                            value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium">Username</label>
                                        <input type="text" class="form-control form-control-premium bg-light"
                                            value="<?= htmlspecialchars($user['username']) ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium">Mata Pelajaran</label>
                                        <input type="text" class="form-control form-control-premium bg-light"
                                            value="<?= htmlspecialchars($user['subject_name'] ?? '-') ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label-premium">
                                            <?= !empty($user['nip']) ? 'NIP' : 'NUPTK' ?>
                                        </label>
                                        <input type="text" class="form-control form-control-premium bg-light"
                                            value="<?= htmlspecialchars(!empty($user['nip']) ? $user['nip'] : ($user['nuptk'] ?? '-')) ?>"
                                            readonly>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label-premium">Email</label>
                                        <input type="email" class="form-control form-control-premium" name="email"
                                            value="<?= htmlspecialchars($user['email']) ?>">
                                    </div>
                                </div>
                                <button type="submit" name="update_profile"
                                    class="btn text-white fw-bold py-3 w-100 shadow-sm"
                                    style="background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); border-radius: 12px; border: none; transition: transform 0.2s;">
                                    <i class="fas fa-save me-2"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>

                        <!-- Password Change Tab -->
                        <div class="tab-pane fade" id="password">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label-premium">Password Saat Ini</label>
                                    <input type="password" class="form-control form-control-premium"
                                        name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label-premium">Password Baru</label>
                                    <input type="password" class="form-control form-control-premium" name="new_password"
                                        required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label-premium">Konfirmasi Password Baru</label>
                                    <input type="password" class="form-control form-control-premium"
                                        name="confirm_password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn btn-primary w-100 fw-bold py-3"
                                    style="border-radius: 12px;">
                                    <i class="fas fa-shield-alt me-2"></i> Perbarui Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activate tab if hash exists in URL
        document.addEventListener('DOMContentLoaded', function () {
            if (window.location.hash) {
                const tabTrigger = new bootstrap.Tab(document.querySelector(`a[href="${window.location.hash}"]`));
                tabTrigger.show();
            }

            // Add hash to URL when tab is clicked
            document.querySelectorAll('.nav-pills .nav-link').forEach(tab => {
                tab.addEventListener('click', function (e) {
                    window.location.hash = e.target.getAttribute('href');
                });
            });
        });
    </script>
    <?php require_once '../includes/footer.php'; ?>
</body>

</html>