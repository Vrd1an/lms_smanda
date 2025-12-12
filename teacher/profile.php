<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Get current user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error'] = "Pengguna tidak ditemukan!";
    header('Location: dashboard.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    if (isset($_POST['update_profile'])) {
        // Handle profile update
        $full_name = $_POST['full_name'];
        $username = $_POST['username'];
        $email = $_POST['email'];
        $nis = $_POST['nis'] ?? '';
        
        // Validate required fields
        if (empty($full_name)) $errors[] = "Nama lengkap wajib diisi";
        if (empty($username)) $errors[] = "Username wajib diisi";
        
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->fetch()) $errors[] = "Username sudah digunakan";
        
        // Check if email exists
        if (!empty($email)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) $errors[] = "Email sudah digunakan";
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, id_type = ?, id_number = ? WHERE id = ?");
                $stmt->execute([$full_name, $username, $email, $id_type, $id_number, $user_id]);
                
                $_SESSION['success'] = "Profil berhasil diperbarui!";
                $_SESSION['username'] = $username;
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
            } catch (PDOException $e) {
                $_SESSION['error'] = "Gagal memperbarui profil: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = implode("<br>", $errors);
        }
    } 
    elseif (isset($_POST['change_password'])) {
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
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e73df;
            --success: #1cc88a;
            --danger: #e74a3b;
            --warning: #f6c23e;
        }
        .profile-card {
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }
        .profile-header {
            background-color: var(--primary);
            color: white;
            padding: 1.5rem;
            border-radius: 0.35rem 0.35rem 0 0;
        }
        .profile-picture {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 0.15rem 0.5rem rgba(0,0,0,0.1);
        }
        .badge-role {
            font-size: 1rem;
            padding: 0.5rem 1rem;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary);
        }
        .nav-pills .nav-link {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header with Back Button -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-user-circle me-2"></i> Profil Saya
            </h1>
            <a href="dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        <!-- Notification Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-4">
                <!-- Profile Summary Card -->
                <div class="card profile-card mb-4">
                    <div class="profile-header text-center">
                        <div class="d-flex justify-content-center">
                            <img src="../assets/img/undraw_profile.svg" alt="Profile Picture" class="profile-picture rounded-circle mb-3">
                        </div>
                        <h3 class="mb-1"><?= htmlspecialchars($user['full_name']) ?></h3>
                        <span class="badge badge-role <?= $user['role'] === 'teacher' ? 'bg-teacher' : 'bg-success' ?>">
                            <?= ucfirst(htmlspecialchars($user['role'])) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-user me-2"></i> Username</span>
                                <strong><?= htmlspecialchars($user['username']) ?></strong>
                            </div>
                            <?php if (!empty($user['email'])): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-envelope me-2"></i> Email</span>
                                <strong><?= htmlspecialchars($user['email']) ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($user['id_number'])): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-id-card me-2"></i> <?= !empty($user['id_type']) ? htmlspecialchars(strtoupper($user['id_type'])) : 'ID' ?></span>
                                <strong><?= htmlspecialchars($user['id_number']) ?></strong>
                            </div>
                            <?php endif; ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span><i class="fas fa-calendar-alt me-2"></i> Bergabung</span>
                                <strong><?= date('d M Y', strtotime($user['created_at'])) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <!-- Profile Edit Card -->
                <div class="card profile-card">
                    <div class="card-header py-3">
                        <ul class="nav nav-pills card-header-pills">
                            <li class="nav-item">
                                <a class="nav-link active" href="#profile" data-bs-toggle="tab">
                                    <i class="fas fa-user-edit me-1"></i> Edit Profil
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#password" data-bs-toggle="tab">
                                    <i class="fas fa-key me-1"></i> Ubah Password
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content">
                            <!-- Profile Edit Tab -->
                            <div class="tab-pane fade show active" id="profile">
                                <form method="POST" action="profile.php">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="full_name" class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="username" class="form-label">Username</label>
                                            <input type="text" class="form-control" id="username" name="username" 
                                                   value="<?= htmlspecialchars($user['username']) ?>" required>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?= htmlspecialchars($user['email']) ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label for="nip" class="form-label">Nomor Identitas</label>
                                            <select class="form-control" id="id_type" name="id_type">
                                                <option value="">Pilih Nomor Identitas</option>
                                                <option value="nip" <?= (isset($user['id_type']) && $user['id_type'] === 'nip') ? 'selected' : '' ?>>NIP</option>
                                                <option value="nuptk" <?= (isset($user['id_type']) && $user['id_type'] === 'nuptk') ? 'selected' : '' ?>>NUPTK</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label for="nuptk" class="form-label">Nomor Identitas</label>
                                            <input type="text" class="form-control" id="nip" name="nip" 
                                                   value="<?= htmlspecialchars($user['nip'] ?? '') ?>" 
                                                   placeholder="Masukkan nomor NIP atau NUPTK">
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" name="update_profile" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Password Change Tab -->
                            <div class="tab-pane fade" id="password">
                                <form method="POST" action="profile.php">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Password Saat Ini</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">Password Baru</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" name="change_password" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Simpan Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activate tab if hash exists in URL
        document.addEventListener('DOMContentLoaded', function() {
            if (window.location.hash) {
                const tabTrigger = new bootstrap.Tab(document.querySelector(`a[href="${window.location.hash}"]`));
                tabTrigger.show();
            }
            
            // Add hash to URL when tab is clicked
            document.querySelectorAll('.nav-pills .nav-link').forEach(tab => {
                tab.addEventListener('click', function(e) {
                    window.location.hash = e.target.getAttribute('href');
                });
            });
        });
    </script>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>