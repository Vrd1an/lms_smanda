<?php
session_start();
require_once 'config/database.php';

// Check if reset token is valid
if (!isset($_SESSION['reset_token_id']) || !isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_token_expires'])) {
    header("Location: forgot_password.php");
    exit();
}

// Check if token expired
if (time() > $_SESSION['reset_token_expires']) {
    unset($_SESSION['reset_token_id'], $_SESSION['reset_user_id'], $_SESSION['reset_token_expires'], $_SESSION['reset_email']);
    header("Location: forgot_password.php?error=expired");
    exit();
}

$error_message = '';
$success_message = '';

/* ================= PROSES RESET PASSWORD ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate passwords
    if (strlen($new_password) < 6) {
        $error_message = "Password minimal 6 karakter.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Password dan konfirmasi password tidak cocok.";
    } else {
        try {
            // Fetch current password from database
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['reset_user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Check if new password is same as old password
            if ($user && password_verify($new_password, $user['password'])) {
                $error_message = "Password baru tidak boleh sama dengan password lama. Silakan gunakan password yang berbeda.";
            } else {
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                // Update password
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $_SESSION['reset_user_id']]);

                // Clear all reset tokens for this user
                $stmt = $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?");
                $stmt->execute([$_SESSION['reset_user_id']]);

                // Clear session
                unset($_SESSION['reset_token_id'], $_SESSION['reset_user_id'], $_SESSION['reset_token_expires'], $_SESSION['reset_email']);

                // Set success message and redirect
                $_SESSION['password_reset_success'] = true;
                header("Location: login.php");
                exit();
            }

        } catch (PDOException $e) {
            $error_message = "Terjadi kesalahan. Silakan coba lagi.";
            error_log("Password Reset Error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - LMS SMAN 2 Cianjur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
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

        .overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.8), rgba(59, 91, 219, 0.8));
            z-index: -1;
        }

        .container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }

        .card {
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .2);
            text-align: center;
        }

        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #4e73df, #3b5bdb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(78, 115, 223, 0.3);
        }

        .logo i {
            font-size: 36px;
            color: white;
        }

        h2 {
            color: #1f2937;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        label {
            display: block;
            color: #374151;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .input-group {
            position: relative;
        }

        .input-group i.fa-lock {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            pointer-events: none;
        }

        .input-group .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
            z-index: 10;
            padding: 8px;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .input-group .toggle-password:hover {
            color: #4e73df;
            background: rgba(78, 115, 223, 0.1);
        }

        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 12px 50px 12px 45px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
        }

        .password-strength {
            margin-top: 8px;
            font-size: 12px;
        }

        .strength-bar {
            height: 4px;
            background: #e5e7eb;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4e73df, #3b5bdb);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(78, 115, 223, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 115, 223, 0.4);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: left;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .password-requirements {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: left;
        }

        .password-requirements h4 {
            font-size: 14px;
            color: #374151;
            margin-bottom: 10px;
        }

        .password-requirements ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .password-requirements li {
            font-size: 12px;
            color: #6b7280;
            padding: 3px 0;
        }

        .password-requirements li i {
            margin-right: 8px;
            color: #9ca3af;
        }

        .password-requirements li.valid i {
            color: #10b981;
        }
    </style>
</head>

<body>
    <div class="background-image"></div>
    <div class="overlay"></div>

    <div class="container">
        <div class="card">
            <div class="logo">
                <i class="fas fa-lock"></i>
            </div>

            <h2>Reset Password</h2>
            <p class="subtitle">Buat password baru untuk akun Anda</p>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error_message ?>
                </div>
            <?php endif; ?>

            <div class="password-requirements">
                <h4><i class="fas fa-info-circle"></i> Persyaratan Password:</h4>
                <ul id="requirements">
                    <li id="req-length"><i class="fas fa-circle"></i> Minimal 6 karakter</li>
                    <li id="req-match"><i class="fas fa-circle"></i> Password harus sama</li>
                </ul>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="new_password" name="new_password"
                            placeholder="Masukkan password baru" required>
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('new_password')"></i>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthBar"></div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password"
                            placeholder="Ulangi password baru" required>
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Reset Password
                </button>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId) {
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

        // Password validation
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const reqLength = document.getElementById('req-length');
        const reqMatch = document.getElementById('req-match');

        function validatePassword() {
            const password = newPassword.value;
            const confirm = confirmPassword.value;

            // Length check
            if (password.length >= 6) {
                reqLength.classList.add('valid');
            } else {
                reqLength.classList.remove('valid');
            }

            // Match check
            if (password && confirm && password === confirm) {
                reqMatch.classList.add('valid');
            } else {
                reqMatch.classList.remove('valid');
            }

            // Strength bar
            let strength = 0;
            if (password.length >= 6) strength += 33;
            if (password.length >= 8) strength += 33;
            if (/[A-Z]/.test(password) && /[a-z]/.test(password)) strength += 17;
            if (/\d/.test(password)) strength += 17;

            strengthBar.style.width = strength + '%';

            if (strength < 33) {
                strengthBar.style.background = '#e74a3b';
            } else if (strength < 66) {
                strengthBar.style.background = '#f6c23e';
            } else {
                strengthBar.style.background = '#1cc88a';
            }
        }

        newPassword.addEventListener('input', validatePassword);
        confirmPassword.addEventListener('input', validatePassword);
    </script>
</body>

</html>