<?php
session_start();
require_once 'config/database.php';
require_once 'includes/EmailHelper.php';

$error_message = '';
$processing = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Validate email format
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid.";
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error_message = "Email tidak terdaftar dalam sistem.";
        } else {
            try {
                // Set timezone untuk konsistensi
                date_default_timezone_set('Asia/Jakarta');

                // Generate 6-digit OTP
                $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

                // Save OTP to database (expires_at dihitung otomatis oleh MySQL)
                $stmt = $pdo->prepare("
                    INSERT INTO password_reset_tokens (user_id, email, otp_code, expires_at, is_used, created_at)
                    VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), FALSE, NOW())
                ");
                $stmt->execute([$user['id'], $email, $otp]);

                // Send OTP via email (TIDAK DITAMPILKAN DI HALAMAN)
                $emailSent = EmailHelper::sendOTPEmail(
                    $email,
                    $user['full_name'],
                    $otp,
                    $user['id']
                );

                if ($emailSent) {
                    // Store email in session for verification page
                    $_SESSION['reset_email'] = $email;

                    // Redirect to OTP verification page
                    header("Location: verify_otp.php");
                    exit();
                } else {
                    $error_message = "Gagal mengirim email. Pastikan koneksi internet Anda stabil.";
                }

            } catch (PDOException $e) {
                $error_message = "Terjadi kesalahan sistem. Silakan coba lagi.";
                error_log("Forgot Password Error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - LMS SMAN 2 Cianjur</title>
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

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        input[type="email"] {
            width: 100%;
            padding: 12px 12px 12px 45px;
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
            margin-bottom: 15px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 115, 223, 0.4);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .back-link {
            display: inline-block;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
            margin-top: 10px;
        }

        .back-link:hover {
            color: #4e73df;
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

        .info-box {
            background: #f3f4f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: left;
        }

        .info-box h4 {
            font-size: 14px;
            color: #374151;
            margin-bottom: 10px;
        }

        .info-box ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .info-box li {
            font-size: 12px;
            color: #6b7280;
            padding: 3px 0;
        }

        .info-box li i {
            margin-right: 8px;
            color: #4e73df;
        }
    </style>
</head>

<body>
    <div class="background-image"></div>
    <div class="overlay"></div>

    <div class="container">
        <div class="card">
            <div class="logo">
                <i class="fas fa-key"></i>
            </div>

            <h2>Lupa Password?</h2>
            <p class="subtitle">Masukkan email Anda untuk menerima kode OTP</p>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error_message ?>
                </div>
            <?php endif; ?>

            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> Informasi:</h4>
                <ul>
                    <li><i class="fas fa-check"></i> Kode OTP akan dikirim ke email Anda</li>
                    <li><i class="fas fa-check"></i> Kode berlaku selama 10 menit</li>
                    <li><i class="fas fa-check"></i> Pastikan koneksi internet stabil</li>
                </ul>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="contoh@example.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
                    </div>
                </div>

                <button type="submit" class="btn-submit" <?= $processing ? 'disabled' : '' ?>>
                    <i class="fas fa-paper-plane"></i> Kirim Kode OTP
                </button>
            </form>

            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Login
            </a>
        </div>
    </div>
</body>

</html>