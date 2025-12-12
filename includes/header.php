<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'LMS'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Modern Header Styles - Consistent Across All Pages */
        :root {
            --primary-blue: #2563eb;
            --primary-hover: #1d4ed8;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --danger-red: #ef4444;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --transition: all 0.2s ease-in-out;
        }
        
        header {
            background-color: var(--white);
            padding: 1rem 2rem;
            box-shadow: var(--shadow-md);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 72px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .header-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
        }
        
        .logo-icon {
            font-size: 2rem;
            color: var(--primary-blue);
            transition: var(--transition);
        }
        
        .header-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0;
            transition: var(--transition);
        }
        
        .header-brand:hover .logo-icon,
        .header-brand:hover .header-title {
            color: var(--primary-hover);
            transform: translateY(-1px);
        }
        
        .header-controls {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        
        .nav-button {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            background: none;
            font-size: 0.95rem;
        }
        
        .language-btn {
            color: var(--text-light);
        }
        
        .language-btn:hover {
            color: var(--text-dark);
            background: rgba(0,0,0,0.05);
        }
        
        .task-btn {
            background-color: var(--primary-blue);
            color: var(--white);
        }
        
        .task-btn:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        
        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: 0.5rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-blue);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-sm);
        }
        
        .logout-btn {
            color: var(--danger-red);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            transition: var(--transition);
            padding: 0.5rem;
            border-radius: 0.5rem;
        }
        
        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.1);
        }
    </style>
</head>
<body>
    <header>
        <a href="dashboard.php" class="header-brand">
            <i class="fas fa-graduation-cap logo-icon"></i>
            <h1 class="header-title">
                <?php 
                if (isset($_SESSION['full_name'])) {
                    echo htmlspecialchars($_SESSION['full_name']);
                } else {
                    echo 'Learning Management System';
                }
                ?>
            </h1>
        </a>
        
        <div class="header-controls">
            <div class="language-selector">
                <button class="nav-button language-btn">
                    <i class="fas fa-globe"></i>
                    <span>English</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
            </div>
            
            <?php if (isStudent()): ?>
                <button class="nav-button task-btn">
                    <i class="fas fa-tasks"></i>
                    <span>Tasks</span>
                </button>
            <?php endif; ?>
            
            <div class="user-menu">
                <a href="profile.php" class="user-avatar" title="My Profile">
                    <?php echo isset($_SESSION['full_name']) ? substr($_SESSION['full_name'], 0, 1) : 'U'; ?>
                </a>
                <a href="../auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </header>
    <main class="container">