<?php
session_start();
require_once 'config/database.php';

// Redirect jika sudah login
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            exit();
        case 'teacher':
            header('Location: teacher/dashboard.php');
            exit();
        case 'student':
            header('Location: student/dashboard.php');
            exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'];
    $password = $_POST['password'];

    $isNisn = is_numeric($login);
    
    if ($isNisn) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE nis = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    }
    
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nis'] = $user['nis'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];

        switch ($user['role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'teacher':
                header('Location: teacher/dashboard.php');
                break;
            case 'student':
                header('Location: student/dashboard.php');
                break;
        }
        exit();
    } else {
        $error = "Login failed. Please check your NISN/username and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LMS SMAN 2 CIANJUR</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* [CSS tetap sama seperti sebelumnya] */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .background-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://ucarecdn.com/e4787ce7-1ad7-4f1f-91e7-7edde4e4ce3a/bg.jpg') no-repeat center center;
            background-size: cover;
            filter: blur(2px);
            transform: scale(1.05); /* Prevents blur edge effect */
            z-index: -2;
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            /* background-color: rgba(18, 116, 214, 0.85); */
            z-index: -1;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
            background-color: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            transform: translateY(0);
            transition: transform 0.3s, box-shadow 0.3s;
            margin: 20px;
            backdrop-filter: blur(5px);
        }

        /* .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        } */

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .login-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .school-logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .school-logo img {
            height: 80px;
            margin-bottom: 10px;
        }

        .school-name {
            color: #2c3e50;
            font-weight: 600;
            font-size: 1.2em;
            margin-bottom: 5px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            background-color: #f9f9f9;
        }

        .form-group input:focus {
            border-color: #3498db;
            background-color: #fff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        .btn {
            background: linear-gradient(to right, #3498db, #1274d6);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            width: 100%;
            transition: all 0.3s;
            margin-top: 10px;
            letter-spacing: 0.5px;
        }

        .btn-register {
            background: transparent;
            color: #27ae60;
            border: 2px solid #27ae60;
            padding: 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            width: 100%;
            transition: all 0.3s;
            margin-top: 15px;
            letter-spacing: 0.5px;
            text-decoration: none;
            display: block;
            text-align: center;
        }

        .btn-register:hover {
            background: #27ae60;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        /* .btn:hover {
            background: linear-gradient(to right, #2980b9, #0d5cb6);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        } */

        .alert {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-size: 14px;
            text-align: center;
        }

        .alert-danger {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }

        .login-note {
            font-size: 13px;
            color: #7f8c8d;
            margin-top: 5px;
            font-style: italic;
        }

        .footer-links {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #7f8c8d;
        }

        .footer-links a {
            color: #3498db;
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: #2980b9;
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
                margin: 15px;
            }
            
            .school-logo img {
                height: 60px;
            }
        }
        /* ... semua style yang ada sebelumnya ... */
    </style>
</head>
<body>
    <div class="background-image"></div>
    <div class="overlay"></div>
    
    <div class="login-container">
        <div class="school-logo">
            <img src="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" alt="SMAN 2 CIANJUR Logo">
            <div class="school-name">SMAN 2 CIANJUR</div>
            <div>Learning Management System</div>
        </div>
        
        <div class="login-header">
            <h2>Login to Your Account</h2>
            <p>Enter your credentials to access the system</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>NISN or Username</label>
                <input type="text" name="login" 
                       placeholder="Enter your NISN or username"
                       required>
                <p class="login-note">You can login using your student ID or username</p>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        
        <a href="https://ppdb.smandacianjur.sch.id/?_gl=1%2Apjqyq8%2A_ga%2AMTExMzAyOTExMy4xNzY0OTkyNjEx%2A_ga_0XBTH59XV3%2AczE3NjUzNDgwODYkbzIkZzAkdDE3NjUzNDgwODYkajYwJGwwJGgw" class="btn-register">
            Create New Account
        </a>
        
        <div class="footer-links" style="margin-top: 20px;">
            Need help? <a href="https://wa.me/qr/B3HJ6Z5NQ6E5C1">Contact Support</a>
        </div>
    </div>
</body>
</html>