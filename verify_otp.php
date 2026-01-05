<?php
session_start();
require_once 'config/database.php';

// Check if email is set in session
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$error_message = '';
$email = $_SESSION['reset_email'];

/* ================= PROSES VERIFIKASI OTP ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp_input = trim($_POST['otp']);

    // Validate OTP format (6 digits)
    if (!preg_match('/^\d{6}$/', $otp_input)) {
        $error_message = "Kode OTP harus 6 digit angka.";
    } else {
        // Check OTP in database - Check expiration separately
        $stmt = $pdo->prepare("
            SELECT *, 
                   TIMESTAMPDIFF(SECOND, NOW(), expires_at) as seconds_remaining
            FROM password_reset_tokens 
            WHERE email = ? 
              AND otp_code = ? 
              AND is_used = FALSE
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$email, $otp_input]);
        $token = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($token) {
            // Check if expired
            if ($token['seconds_remaining'] > 0) {
                // Valid OTP - Mark as used
                $stmt = $pdo->prepare("UPDATE password_reset_tokens SET is_used = TRUE WHERE id = ?");
                $stmt->execute([$token['id']]);

                // Create reset session token
                $_SESSION['reset_token_id'] = $token['id'];
                $_SESSION['reset_user_id'] = $token['user_id'];
                $_SESSION['reset_token_expires'] = time() + (15 * 60); // 15 minutes

                // Redirect to reset password page
                header("Location: reset_password.php");
                exit();
            } else {
                // OTP found but expired
                $error_message = "Kode OTP sudah kadaluarsa (" . abs($token['seconds_remaining']) . " detik yang lalu). Silakan minta kode baru.";
            }
        } else {
            $error_message = "Kode OTP tidak valid. Periksa kembali kode yang Anda masukkan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP - LMS SMAN 2 Cianjur</title>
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
            margin-bottom: 10px;
        }

        .email-display {
            background: #f3f4f6;
            padding: 10px;
            border-radius: 8px;
            color: #4e73df;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .otp-input-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 25px;
        }

        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .otp-input:focus {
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

        .resend-link {
            display: block;
            color: #4e73df;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .resend-link:hover {
            text-decoration: underline;
        }

        .back-link {
            display: block;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .timer {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .timer strong {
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
                <i class="fas fa-shield-alt"></i>
            </div>

            <h2>Verifikasi OTP</h2>
            <p class="subtitle">Kode OTP telah dikirim ke:</p>
            <div class="email-display">
                <i class="fas fa-envelope"></i>
                <?= htmlspecialchars($email) ?>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= $error_message ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="otpForm">
                <div class="otp-input-group">
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                    <input type="text" class="otp-input" maxlength="1" pattern="\d" required>
                </div>
                <input type="hidden" name="otp" id="otpValue">

                <div class="timer">
                    Kode berlaku selama: <strong id="countdown">10:00</strong>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-check-circle"></i> Verifikasi OTP
                </button>
            </form>

            <a href="forgot_password.php" class="resend-link">
                <i class="fas fa-redo"></i> Kirim Ulang Kode OTP
            </a>

            <a href="login.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Login
            </a>
        </div>
    </div>

    <script>
        // OTP Input Auto-focus
        const otpInputs = document.querySelectorAll('.otp-input');
        const otpValue = document.getElementById('otpValue');
        const form = document.getElementById('otpForm');

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                const value = e.target.value;

                // Only allow digits
                if (!/^\d$/.test(value)) {
                    e.target.value = '';
                    return;
                }

                // Move to next input
                if (value && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }

                // Update hidden input
                updateOTPValue();
            });

            input.addEventListener('keydown', (e) => {
                // Move to previous input on backspace
                if (e.key === 'Backspace' && !e.target.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });

            // Auto-select on focus
            input.addEventListener('focus', (e) => {
                e.target.select();
            });
        });

        function updateOTPValue() {
            const otp = Array.from(otpInputs).map(input => input.value).join('');
            otpValue.value = otp;
        }

        // Countdown timer (10 minutes)
        let timeLeft = 600; // 10 minutes in seconds
        const countdownEl = document.getElementById('countdown');

        function updateCountdown() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownEl.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;

            if (timeLeft <= 0) {
                countdownEl.textContent = 'Kadaluarsa';
                countdownEl.style.color = '#e74a3b';
            } else {
                timeLeft--;
                setTimeout(updateCountdown, 1000);
            }
        }

        updateCountdown();

        // Auto-focus first input
        otpInputs[0].focus();

        // Form submission
        form.addEventListener('submit', (e) => {
            updateOTPValue();
        });
    </script>
</body>

</html>