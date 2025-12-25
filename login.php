<?php
session_start();
require_once 'config/database.php';

/* ================= REDIRECT JIKA SUDAH LOGIN ================= */
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') header('Location: admin/dashboard.php');
    if ($_SESSION['role'] === 'teacher') header('Location: teacher/dashboard.php');
    if ($_SESSION['role'] === 'student') header('Location: student/dashboard.php');
    exit();
}

$activeRole = $_POST['active_role'] ?? 'student';

/* ================= PROSES LOGIN ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']);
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
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        if ($user['role'] === 'admin') header('Location: admin/dashboard.php');
        if ($user['role'] === 'teacher') header('Location: teacher/dashboard.php');
        if ($user['role'] === 'student') header('Location: student/dashboard.php');
        exit();
    } else {
        $error = "Login gagal. Periksa kembali data Anda.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login LMS SMAN 2 Cianjur</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif}
body{
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
}
.background-image{
    position:absolute;
    inset:0;
    background:url('https://ucarecdn.com/e4787ce7-1ad7-4f1f-91e7-7edde4e4ce3a/bg.jpg') center/cover;
    filter:blur(2px);
    transform:scale(1.05);
    z-index:-2;
}

/* ===== FLIP WRAPPER ===== */
.flip-wrapper{
    perspective:1200px;
    width:100%;
    max-width:450px;

    /* ⬅️ INI YANG MEMBUAT CARD NAIK SEDIKIT */
    transform: translateY(-40px);
}

.flip-card{
    width:100%;
    position:relative;
    transition:transform .7s ease;
    transform-style:preserve-3d;
    min-height:560px;
}
.flip-card.flipped{
    transform: rotateY(180deg);
}

/* ===== CARD FACE ===== */
.card-face{
    position:absolute;
    width:100%;
    backface-visibility:hidden;
}
.card-back{
    transform: rotateY(180deg);
}

/* ===== LOGIN CONTAINER ===== */
.login-container{
    background:#fff;
    padding:40px;
    border-radius:12px;
    box-shadow:0 15px 35px rgba(0,0,0,.2);
    text-align:center;
}

/* ===== CONTENT ===== */
.school-logo img{height:80px}
.school-name{font-weight:600;color:#2c3e50;margin-top:8px}
.login-header h2{margin:15px 0 5px;color:#2c3e50}
.login-header p{font-size:14px;color:#7f8c8d}

.form-group{text-align:left;margin-top:20px}
.form-group label{font-size:14px;color:#2c3e50;font-weight:500}
.form-group input{
    width:100%;
    padding:14px;
    border:2px solid #e0e0e0;
    border-radius:8px;
    margin-top:6px;
    font-size:14px;
}
.form-group input:focus{
    outline:none;
    border-color:#3498db;
}

.btn{
    margin-top:22px;
    width:100%;
    padding:14px;
    border:none;
    border-radius:8px;
    background:linear-gradient(to right,#3498db,#1274d6);
    color:#fff;
    font-size:16px;
    font-weight:500;
    cursor:pointer;
}

.alert{
    margin-top:15px;
    padding:12px;
    background:#ffebee;
    color:#c62828;
    border-radius:6px;
    font-size:14px;
}

/* ===== SWITCH ===== */
.role-switch{
    margin-top:30px;
    display:flex;
    justify-content:center;
}
.switch-btn{
    width:52px;
    height:52px;
    border-radius:50%;
    border:2px solid #3498db;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:24px;
    color:#3498db;
    transition:.3s;
}
.switch-btn:hover{
    background:#3498db;
    color:#fff;
    transform:rotate(180deg);
}
.role-label{
    margin-top:10px;
    font-size:13px;
    color:#555;
    font-weight:500;
}
</style>
</head>

<body>
<div class="background-image"></div>

<div class="flip-wrapper">
<div id="flipCard" class="flip-card <?= $activeRole==='teacher'?'flipped':'' ?>">

<!-- ================= FRONT : SISWA ================= -->
<div class="card-face">
    <div class="login-container">
        <div class="school-logo">
            <img src="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png">
            <div class="school-name">SMAN 2 CIANJUR</div>
            <small>Learning Management System</small>
        </div>

        <div class="login-header">
            <h2>Login Siswa</h2>
            <p>Enter your credentials to access the system</p>
        </div>

        <?php if(isset($error) && $activeRole==='student'): ?>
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
                <input type="password" name="password" required>
            </div>
            <button class="btn">Login</button>
        </form>

        <div class="role-switch">
            <div class="switch-btn" onclick="switchRole()">↻</div>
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

        <?php if(isset($error) && $activeRole==='teacher'): ?>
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
                <input type="password" name="password" required>
            </div>
            <button class="btn">Login</button>
        </form>

        <div class="role-switch">
            <div class="switch-btn" onclick="switchRole()">↻</div>
        </div>
        <div class="role-label">Mode: Guru & Admin</div>
    </div>
</div>

</div>
</div>

<script>
function switchRole(){
    document.getElementById('flipCard').classList.toggle('flipped');
}
</script>
</body>
</html>
