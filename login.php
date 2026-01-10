<?php
session_start();
require_once 'config/database.php';

/* ================= REDIRECT JIKA SUDAH LOGIN ================= */
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin')
        header('Location: admin/dashboard.php');
    if ($_SESSION['role'] === 'teacher')
        header('Location: teacher/dashboard.php');
    if ($_SESSION['role'] === 'student')
        header('Location: student/dashboard.php');
    exit();
}

$activeRole = $_POST['active_role'] ?? 'student';
$showErrorOverlay = false;
$showSuccessMessage = false;

// Check for password reset success
if (isset($_SESSION['password_reset_success'])) {
    $showSuccessMessage = true;
    unset($_SESSION['password_reset_success']);
}

/* ================= PROSES LOGIN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    /* ===== MODE SISWA ===== */
    if ($activeRole === 'student') {
        $stmt = $pdo->prepare("
            SELECT u.*
            FROM users u
            JOIN students s ON s.user_id = u.id
            WHERE u.role = 'student'
            AND (s.nis = ? OR u.email = ? OR u.username = ?)
            LIMIT 1
        ");
        $stmt->execute([$login, $login, $login]);

        /* ===== MODE GURU / ADMIN ===== */
    } else {
        $stmt = $pdo->prepare("
            SELECT u.*
            FROM users u
            LEFT JOIN teachers t ON t.user_id = u.id
            WHERE u.role IN ('teacher','admin')
            AND (
                t.nip = ?
                OR t.nuptk = ?
                OR u.email = ?
                OR u.username = ?
            )
            LIMIT 1
        ");
        $stmt->execute([$login, $login, $login, $login]);
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        if ($user['role'] === 'admin')
            header('Location: admin/dashboard.php');
        if ($user['role'] === 'teacher')
            header('Location: teacher/dashboard.php');
        if ($user['role'] === 'student')
            header('Location: student/dashboard.php');
        exit();
    } else {
        $showErrorOverlay = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login LMS SMAN 2 Cianjur</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif
        }

        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }

        .background-image {
            position: absolute;
            inset: 0;
            background: url('https://ucarecdn.com/e4787ce7-1ad7-4f1f-91e7-7edde4e4ce3a/bg.jpg') center/cover;
            filter: blur(2px);
            transform: scale(1.05);
            z-index: -2;
        }

        /* ===== FLIP WRAPPER ===== */
        .flip-wrapper {
            perspective: 1200px;
            width: 100%;
            max-width: 450px;
            transform: translateY(-40px);
            position: relative;
            /* Untuk contain overlay */
        }

        .flip-card {
            width: 100%;
            position: relative;
            transition: transform .7s ease;
            transform-style: preserve-3d;
            min-height: 560px;
        }

        .flip-card.flipped {
            transform: rotateY(180deg);
        }

        /* ===== CARD FACE ===== */
        .card-face {
            position: absolute;
            width: 100%;
            backface-visibility: hidden;
        }

        .card-back {
            transform: rotateY(180deg);
        }

        /* ===== LOGIN CONTAINER ===== */
        .login-container {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .2);
            text-align: center;
        }

        /* ===== CONTENT ===== */
        .school-logo img {
            height: 80px
        }

        .school-name {
            font-weight: 600;
            color: #2c3e50;
            margin-top: 8px
        }

        .login-header h2 {
            margin: 15px 0 5px;
            color: #2c3e50
        }

        .login-header p {
            font-size: 14px;
            color: #7f8c8d
        }

        .form-group {
            text-align: left;
            margin-top: 20px
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #333;
        }

        .form-group .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 12px 50px 12px 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: .3s;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #3498db;
            z-index: 10;
            padding: 8px;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all 0.3s;
            font-size: 16px;
        }

        .toggle-password:hover {
            color: #2980b9;
            background: rgba(52, 152, 219, 0.1);
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
        }

        .btn {
            margin-top: 22px;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(to right, #3498db, #1274d6);
            color: #fff;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
        }

        .alert {
            margin-top: 15px;
            padding: 12px;
            background: #ffebee;
            color: #c62828;
            border-radius: 6px;
            font-size: 14px;
        }

        /* ===== SWITCH ===== */
        .role-switch {
            margin-top: 30px;
            display: flex;
            justify-content: center;
        }

        .switch-btn {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            border: 2px solid #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 24px;
            color: #3498db;
            transition: .3s;
        }

        .switch-btn:hover {
            background: #3498db;
            color: #fff;
            transform: rotate(180deg);
        }

        .role-label {
            margin-top: 10px;
            font-size: 13px;
            color: #555;
            font-weight: 500;
        }

        /* ===== OVERLAY NOTIFICATION ===== */
        .overlay-notification {
            position: fixed;
            /* Fullscreen overlay */
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .overlay-notification.active {
            opacity: 1;
            visibility: visible;
        }

        .notification-content {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            padding: 25px 30px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            position: absolute;
        }

        width: 100%;
        max-width: 450px;
        /* fallback */

        /* supaya kiri kanan pas */
        box-sizing: border-box;
        }



        /* Pastikan benar-benar center */
        .overlay-notification {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .overlay-notification.active .notification-content {
            transform: scale(1);
        }

        .notification-content h3 {
            color: white;
            font-size: 28px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .notification-content p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 18px;
            line-height: 1.5;
        }

        /* ===== ERROR OVERLAY STYLE ===== */
        .error-overlay .notification-content {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .error-overlay .notification-content h3 {
            color: white;
            font-size: 32px;
            margin-bottom: 10px;
        }

        .error-overlay .notification-content p {
            color: rgba(255, 255, 255, 0.95);
            font-size: 20px;
            font-weight: 500;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .flip-wrapper {
                padding: 15px;
                transform: translateY(0);
            }

            .flip-card {
                min-height: 520px;
            }

            .login-container {
                padding: 30px 20px;
            }

            .school-logo img {
                width: 60px;
                height: auto;
            }

            .school-name {
                font-size: 18px;
            }

            .login-header h2 {
                font-size: 20px;
            }

            .notification-content {
                padding: 30px 20px;
            }

            .notification-content h3 {
                font-size: 24px;
            }

            .notification-content p {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="background-image"></div>

    <!-- Overlay Notification untuk Error Login (Fullscreen) -->
    <div class="overlay-notification error-overlay" id="errorOverlay" <?php echo $showErrorOverlay ? 'style="display: flex; opacity: 1; visibility: visible;"' : ''; ?>>
        <div class="notification-content">
            <h3>❌ Login Gagal!</h3>
            <p>Periksa kembali NIS/NIP atau Password Anda.<br>Pastikan Anda memilih mode login yang benar.</p>
        </div>
    </div>

    <!-- Overlay Notification untuk Password Reset Success (Fullscreen) -->
    <div class="overlay-notification" id="successOverlay"
        style="display: <?= $showSuccessMessage ? 'flex' : 'none' ?>; opacity: <?= $showSuccessMessage ? '1' : '0' ?>; visibility: <?= $showSuccessMessage ? 'visible' : 'hidden' ?>;">
        <div class="notification-content" style="background: linear-gradient(135deg, #1cc88a, #17a673);">
            <h3>✅ Password Berhasil Direset!</h3>
            <p>Anda sekarang bisa login dengan password baru Anda.<br>Silakan masukkan kredensial untuk melanjutkan.</p>
        </div>
    </div>


    <div class="flip-wrapper">
        <div id="flipCard" class="flip-card <?= $activeRole === 'teacher' ? 'flipped' : '' ?>">

            <!-- ================= FRONT : SISWA ================= -->
            <div class="card-face">
                <div class="login-container" id="loginBox">
                    <div class="school-logo">
                        <img src="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png">
                        <div class="school-name">SMAN 2 CIANJUR</div>
                        <small>Learning Management System</small>
                    </div>

                    <div class="login-header">
                        <h2>Login Siswa</h2>
                        <p>Enter your credentials to access the system</p>
                    </div>

                    <?php if (isset($error) && $activeRole === 'student'): ?>
                        <div class="alert"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="active_role" value="student">
                        <div class="form-group">
                            <label>NIS / Email / Username</label>
                            <input type="text" name="login" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="password-student" name="password" required>
                                <i class="fas fa-eye toggle-password"
                                    onclick="togglePasswordLogin('password-student')"></i>
                            </div>
                        </div>
                        <button class="btn" type="submit">Login</button>

                        <!-- Forgot Password Link -->
                        <a href="forgot_password.php"
                            style="display: block; margin-top: 15px; text-align: center; color: #4e73df; text-decoration: none; font-size: 14px; font-weight: 600;">
                            <i class="fas fa-key"></i> Lupa Password?
                        </a>
                    </form>

                    <div class="role-switch">
                        <div class="switch-btn" onclick="showRoleSwitchOverlay()">↻</div>
                    </div>
                    <div class="role-label">Mode: Siswa</div>
                </div>
            </div>

            <!-- ================= BACK : GURU / ADMIN ================= -->
            <div class="card-face card-back">
                <div class="login-container">
                    <div class="school-logo">
                        <img src="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png">
                        <div class="school-name">SMAN 2 CIANJUR</div>
                        <small>Learning Management System</small>
                    </div>

                    <div class="login-header">
                        <h2>Login Guru & Admin</h2>
                        <p>Enter your credentials to access the system</p>
                    </div>

                    <?php if (isset($error) && $activeRole === 'teacher'): ?>
                        <div class="alert"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="active_role" value="teacher">
                        <div class="form-group">
                            <label>NIP / NUPTK / Email Belajar</label>
                            <input type="text" name="login" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="password-teacher" name="password" required>
                                <i class="fas fa-eye toggle-password"
                                    onclick="togglePasswordLogin('password-teacher')"></i>
                            </div>
                        </div>
                        <button class="btn" type="submit">Login</button>

                        <!-- Forgot Password Link -->
                        <a href="forgot_password.php"
                            style="display: block; margin-top: 15px; text-align: center; color: #4e73df; text-decoration: none; font-size: 14px; font-weight: 600;">
                            <i class="fas fa-key"></i> Lupa Password?
                        </a>
                    </form>

                    <div class="role-switch">
                        <div class="switch-btn" onclick="showRoleSwitchOverlay()">↻</div>
                    </div>
                    <div class="role-label">Mode: Guru & Admin</div>
                </div>
            </div>

        </div>
    </div>

    <script>

        function positionNotification() {
            const card = document.getElementById('loginCard');
            const notif = document.querySelector('.notification-content');

            if (!card || !notif) return;

            const rect = card.getBoundingClientRect();

            notif.style.left = rect.left + (rect.width / 2) + 'px';
            notif.style.top = rect.top + 120 + 'px'; // sedikit turun biar pas
            notif.style.transform = 'translateX(-50%)';
        }

        // jalankan ketika muncul popup
        setTimeout(positionNotification, 50);
        window.addEventListener('resize', positionNotification);


        function showRoleSwitchOverlay() {
            // Buat overlay element secara dinamis
            const overlay = document.createElement('div');
            overlay.className = 'overlay-notification';
            overlay.id = 'roleSwitchOverlay';
            overlay.style.display = 'flex';

            const flipCard = document.getElementById('flipCard');
            const flipWrapper = document.querySelector('.flip-wrapper'); // Dapatkan flip-wrapper
            const isFlipped = flipCard.classList.contains('flipped');
            const newRole = isFlipped ? 'Siswa' : 'Guru & Admin';

            const loginBox = document.getElementById('loginBox');
            const loginWidth = loginBox.offsetWidth;

            overlay.innerHTML = `
    <div class="notification-content" style="max-width:${loginWidth}px;">
        <h3>Mengganti Mode Login</h3>
        <p>Sedang beralih ke mode <span id="notificationRole">${newRole}</span>...</p>
    </div>
`;


            // Append ke body untuk fullscreen overlay
            document.body.appendChild(overlay);

            // Trigger reflow untuk memastikan transisi berjalan
            void overlay.offsetWidth;

            // Tampilkan overlay dengan animasi
            overlay.style.opacity = '1';
            overlay.style.visibility = 'visible';

            // Setelah 1.5 detik, sembunyikan overlay dan flip card
            setTimeout(() => {
                overlay.style.opacity = '0';
                overlay.style.visibility = 'hidden';

                // Hapus overlay setelah animasi selesai
                setTimeout(() => {
                    if (overlay.parentNode) {
                        overlay.parentNode.removeChild(overlay);
                    }
                    flipCard.classList.toggle('flipped');
                }, 300);
            }, 1500);
        }

        // Fungsi untuk menampilkan error overlay jika ada error login
        document.addEventListener('DOMContentLoaded', function () {
            const errorOverlay = document.getElementById('errorOverlay');
            const successOverlay = document.getElementById('successOverlay');

            // Handle error overlay
            if (errorOverlay.classList.contains('active') || errorOverlay.style.display === 'flex') {
                setTimeout(() => {
                    errorOverlay.style.opacity = '0';
                    errorOverlay.style.visibility = 'hidden';
                    setTimeout(() => {
                        errorOverlay.style.display = 'none';
                    }, 300);
                }, 2000);
            }

            // Handle success overlay
            if (successOverlay && successOverlay.style.display === 'flex') {
                setTimeout(() => {
                    successOverlay.style.opacity = '0';
                    successOverlay.style.visibility = 'hidden';
                    setTimeout(() => {
                        successOverlay.style.display = 'none';
                    }, 300);
                }, 3000); // Tampilkan success selama 3 detik
            }

            // Sembunyikan error overlay jika diklik
            errorOverlay.addEventListener('click', function () {
                this.style.opacity = '0';
                this.style.visibility = 'hidden';
                setTimeout(() => {
                    this.style.display = 'none';
                }, 300);
            });

            // Sembunyikan success overlay jika diklik
            if (successOverlay) {
                successOverlay.addEventListener('click', function () {
                    this.style.opacity = '0';
                    this.style.visibility = 'hidden';
                    setTimeout(() => {
                        this.style.display = 'none';
                    }, 300);
                });
            }
        });

        // Toggle password visibility
        function togglePasswordLogin(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>

</html>
```