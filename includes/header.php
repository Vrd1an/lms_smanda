<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth_check.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'LMS'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* ================= PREMIUM SWEETALERT STYLES ================= */
        .swal2-popup {
            border-radius: 20px !important;
            padding: 2rem !important;
            font-family: 'Poppins', sans-serif !important;
        }

        .swal2-title {
            font-weight: 700 !important;
            color: #2d3748 !important;
        }

        .swal2-styled.swal2-confirm {
            background: linear-gradient(135deg, #4e73df 0%, #1e3cba 100%) !important;
            border-radius: 12px !important;
            padding: 12px 30px !important;
            font-weight: 600 !important;
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.4) !important;
        }

        .swal2-styled.swal2-cancel {
            border-radius: 12px !important;
            padding: 12px 30px !important;
            font-weight: 600 !important;
        }

        .swal2-icon {
            border-width: 3px !important;
        }

        /* ================= GLOBAL RESET ================= */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            width: 100%;
        }

        /* ================= GLOBAL VARIABLES ================= */
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #22c55e;
            --secondary-dark: #16a34a;
            --danger-color: #ef4444;
            --danger-dark: #dc2626;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-700: #374151;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.07);
            --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.15);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --transition: all 0.2s ease;
        }

        /* ================= HEADER STYLES ================= */
        .lms-header {
            width: 100%;
            min-height: 64px;
            background: #ffffff;
            border-bottom: 1px solid var(--gray-200);
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 1001;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--gray-700);
        }

        .header-logo {
            font-size: 24px;
            color: var(--primary-color);
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--gray-700);
            white-space: nowrap;
            overflow: hidden;
            text-truncate: ellipsis;
            max-width: 180px;
        }

        .header-role {
            font-size: 11px;
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-role.student-role {
            background: #dcfce7;
            color: #15803d;
        }

        .header-role.teacher-role {
            background: #e0e7ff;
            color: #4338ca;
        }

        .header-role.admin-role {
            background: #fee2e2;
            color: #991b1b;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* ================= MOBILE MENU TOGGLE ================= */
        .menu-toggle {
            display: none;
            flex-direction: column;
            justify-content: space-between;
            width: 24px;
            height: 18px;
            cursor: pointer;
            z-index: 1002;
            padding: 2px;
        }

        .menu-toggle span {
            display: block;
            width: 100%;
            height: 2px;
            background-color: var(--gray-700);
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .menu-toggle.active span:nth-child(1) {
            transform: translateY(6px) rotate(45deg);
        }

        .menu-toggle.active span:nth-child(2) {
            opacity: 0;
        }

        .menu-toggle.active span:nth-child(3) {
            transform: translateY(-10px) rotate(-45deg);
        }

        /* ================= NAVIGATION WRAPPER ================= */
        .nav-items {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        @media (max-width: 991px) {
            .menu-toggle {
                display: flex;
            }

            .nav-items {
                position: fixed;
                top: 0;
                right: -100%;
                width: 280px;
                height: 100vh;
                background: white;
                flex-direction: column;
                padding: 80px 24px;
                box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
                transition: right 0.3s ease;
                z-index: 1000;
                align-items: stretch;
            }

            .nav-items.active {
                right: 0;
            }

            .header-right {
                gap: 5px;
            }

            .missions-dropdown {
                right: 10px;
                width: calc(100vw - 20px);
                max-width: 350px;
            }
        }

        /* ================= STUDENT QUEST LOG (HARMONIZED) ================= */
        .missions-btn {
            position: relative;
            background: linear-gradient(135deg, #4e73df, #224abe);
            color: white;
            border: none;
            padding: 8px 18px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            font-size: 13px;
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.25);
        }

        .missions-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(78, 115, 223, 0.35);
            background: linear-gradient(135deg, #224abe, #1a36a3);
        }

        .missions-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            background: #e74a3b;
            color: white;
            font-size: 10px;
            font-weight: 800;
            min-width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            animation: pulse-soft 2s infinite;
        }

        @keyframes pulse-soft {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        .missions-dropdown {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            width: 450px;
            max-width: 90vw;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            z-index: 2000;
            border: 1px solid #e3e6f0;
            overflow: hidden;
            animation: modalFadeIn 0.3s ease-out;
        }

        .notification-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(3px);
            z-index: 1999;
        }

        .notification-backdrop.active {
            display: block;
        }

        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translate(-50%, -48%);
            }

            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .missions-header {
            background: linear-gradient(135deg, #f8f9fc 0%, #e9ecef 100%);
            padding: 20px 25px;
            border-bottom: 2px solid #e3e6f0;
            color: #2d3748;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .missions-header i {
            color: #4e73df;
            font-size: 20px;
        }

        .missions-list {
            padding: 10px 0;
            max-height: 400px;
            overflow-y: auto;
        }

        .mission-item {
            padding: 15px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid #f1f3f9;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .mission-item:last-child {
            border-bottom: none;
        }

        .mission-item:hover {
            background-color: #f8f9fc;
            padding-left: 30px;
        }

        .mission-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            background: #f1f3f9;
            color: #4e73df;
        }

        .mission-type-emergency .mission-icon {
            background: #fee2e2;
            color: #dc2626;
        }

        .mission-type-main .mission-icon {
            background: #e0e7ff;
            color: #4338ca;
        }

        .mission-type-loot .mission-icon {
            background: #dcfce7;
            color: #15803d;
        }

        .mission-content {
            flex: 1;
        }

        .mission-title {
            color: #1a202c;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .mission-desc {
            color: #718096;
            font-size: 12px;
        }

        .mission-xp {
            font-size: 11px;
            color: #d97706;
            font-weight: 700;
            margin-top: 4px;
        }

        .mission-status {
            font-size: 10px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        .status-emergency {
            background: #fecaca;
            color: #991b1b;
        }

        .status-active {
            background: #bfdbfe;
            color: #1e40af;
        }

        .status-reward {
            background: #bbf7d0;
            color: #166534;
        }

        .no-missions {
            padding: 40px 20px;
            text-align: center;
            color: #a0aec0;
        }

        .no-missions i {
            display: block;
            font-size: 40px;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        /* ================= USER AVATAR ================= */
        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-weight: 800;
            font-size: 14px;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .user-avatar:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-md);
        }

        /* ================= LOGOUT BUTTON ================= */
        .logout-btn {
            background: var(--gray-100);
            color: var(--danger-color);
            border: 2px solid var(--gray-200);
            padding: 8px 15px;
            border-radius: var(--radius-md);
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-size: 13px;
        }

        .logout-btn:hover {
            background: var(--danger-color);
            color: white;
            border-color: var(--danger-color);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        /* ================= STUDENT NAVIGATION ================= */
        .student-nav-link {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 600;
            padding: 8px 14px;
            border-radius: var(--radius-md);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
        }

        .student-nav-link:hover {
            background: var(--gray-100);
            color: var(--primary-color);
        }

        /* ================= CLOSE DROPDOWN ON CLICK OUTSIDE ================= */
        .dropdown-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.1);
            z-index: 1999;
        }

        /* ================= MOBILE NAVIGATION OVERLAY ================= */
        .mobile-nav-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        .mobile-nav-overlay.active {
            display: block;
        }

        /* ================= TEACHER HEADER NAV (NEW) ================= */
        .header-nav-link {
            text-decoration: none;
            color: var(--gray-700);
            font-weight: 700;
            padding: 8px 16px;
            border-radius: var(--radius-md);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .header-nav-link:hover {
            background: var(--gray-100);
            color: var(--primary-color);
        }

        .header-nav-link.active {
            background: var(--primary-color);
            color: white !important;
        }

        @media (max-width: 991px) {
            .header-nav-link {
                padding: 12px 20px;
                width: 100%;
                border-radius: 0;
                border-bottom: 1px solid var(--gray-100);
            }
        }
    </style>
</head>

<body>

    <!-- ================= HEADER BAR ================= -->
    <header class="lms-header">
        <!-- LEFT BRAND SECTION -->
        <div class="header-left">
            <a href="<?php echo isStudent() ? '/lms/student/dashboard.php' : (isTeacher() ? '/lms/teacher/dashboard.php' : '/lms/admin/dashboard.php'); ?>"
                class="header-brand">
                <div class="header-logo">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <div class="header-title">
                        <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'LMS SMAN 2'); ?>
                    </div>
                    <div class="header-role <?php echo strtolower($_SESSION['role'] ?? ''); ?>-role">
                        <?php
                        $roleName = $_SESSION['role'] ?? 'User';
                        if ($roleName === 'teacher')
                            $roleName = 'Guru';
                        elseif ($roleName === 'student')
                            $roleName = 'Siswa';
                        // Admin stays Admin, or ucfirst will handle it if it's 'admin' -> 'Admin'
                        echo ucfirst($roleName);
                        ?>
                    </div>
                </div>
            </a>
        </div>

        <!-- RIGHT CONTROL AREA -->
        <div class="header-right">
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>

            <div class="nav-items" id="navItems">

                <!-- ================= STUDENT MISSIONS ================= -->
                <?php if (isStudent()):
                    $student_id = $_SESSION['user_id'];
                    $missions = [];

                    // 0. FRIEND REQUESTS (Social Notifications)
                    try {
                        $stmtFriends = $pdo->prepare("
                            SELECT f.id, f.created_at, u.full_name
                            FROM friendships f
                            JOIN users u ON u.id = f.user_id
                            WHERE f.friend_id = ? AND f.status = 'pending'
                            ORDER BY f.created_at DESC LIMIT 5
                        ");
                        $stmtFriends->execute([$student_id]);
                        while ($row = $stmtFriends->fetch()) {
                            $missions[] = [
                                'title' => 'Friend Request',
                                'desc' => $row['full_name'] . ' ingin berteman dengan Anda',
                                'icon' => '<i class="fas fa-user-plus"></i>',
                                'type' => 'friend',
                                'status_text' => 'BARU',
                                'status_class' => 'status-main',
                                'url' => '/lms/student/friends.php'
                            ];
                        }
                    } catch (Exception $e) {
                        // Silent fail if friendships table doesn't exist
                    }

                    // 1. EMERGENCY QUESTS (Active Attendance)
                    $stmtAtt = $pdo->prepare("
                        SELECT a.id, a.course_id, c.course_name, a.end_time 
                        FROM attendances a
                        JOIN courses c ON c.id = a.course_id
                        JOIN enrollments e ON e.course_id = c.id
                        LEFT JOIN attendance_records ar ON ar.attendance_id = a.id AND ar.student_id = ?
                        WHERE e.student_id = ?
                        AND a.is_open = 1
                        AND ar.id IS NULL
                        AND (a.attendance_date = CURDATE())
                    ");
                    $stmtAtt->execute([$student_id, $student_id]);
                    while ($row = $stmtAtt->fetch()) {
                        $missions[] = [
                            'title' => 'Emergency: Absensi!',
                            'desc' => $row['course_name'] . ' - Batas: ' . date('H:i', strtotime($row['end_time'])),
                            'icon' => '<i class="fas fa-clock"></i>',
                            'type' => 'emergency',
                            'status_text' => 'TIME LIMIT',
                            'status_class' => 'status-emergency',
                            'url' => '/lms/student/course_detail.php?id=' . $row['course_id'],
                            'xp' => '50 XP'
                        ];
                    }

                    // 2. MAIN STORY QUESTS (Pending Assignments)
                    $stmtAss = $pdo->prepare("
                        SELECT a.id, a.course_id, c.course_name, a.title, a.due_date
                        FROM assignments a
                        JOIN courses c ON c.id = a.course_id
                        JOIN enrollments e ON e.course_id = c.id
                        LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
                        WHERE e.student_id = ?
                        AND s.id IS NULL
                        ORDER BY a.due_date ASC LIMIT 5
                    ");
                    $stmtAss->execute([$student_id, $student_id]);
                    while ($row = $stmtAss->fetch()) {
                        $missions[] = [
                            'title' => 'Quest: ' . $row['title'],
                            'desc' => $row['course_name'] . ' - Deadline: ' . date('d M', strtotime($row['due_date'])),
                            'icon' => '<i class="fas fa-scroll"></i>',
                            'type' => 'main',
                            'status_text' => 'ACTIVE',
                            'status_class' => 'status-active',
                            'url' => '/lms/student/assignment_detail.php?id=' . $row['id'],
                            'xp' => '150 XP'
                        ];
                    }

                    // 3. LOOT COLLECTED (Recent Grades)
                    $stmtLoot = $pdo->prepare("
                        SELECT s.assignment_id, a.title, s.score, s.submitted_at
                        FROM submissions s
                        JOIN assignments a ON a.id = s.assignment_id
                        WHERE s.student_id = ?
                        AND s.score IS NOT NULL
                        AND s.submitted_at >= (NOW() - INTERVAL 1 DAY)
                        ORDER BY s.submitted_at DESC LIMIT 3
                    ");
                    $stmtLoot->execute([$student_id]);
                    while ($row = $stmtLoot->fetch()) {
                        $missions[] = [
                            'title' => 'Loot Grabbed!',
                            'desc' => 'Tugas ' . $row['title'] . ' telah dinilai: ' . $row['score'],
                            'icon' => '<i class="fas fa-gem"></i>',
                            'type' => 'loot',
                            'status_text' => 'REWARD',
                            'status_class' => 'status-reward',
                            'url' => '/lms/student/assignment_detail.php?id=' . $row['assignment_id'],
                            'xp' => 'SCORE: ' . $row['score']
                        ];
                    }

                    $pending_count = count(array_filter($missions, function ($m) {
                        return $m['type'] !== 'loot';
                    }));
                    ?>
                    <button id="missionBtn" class="missions-btn">
                        <i class="fas fa-bell"></i>
                        <span>Notifikasi</span>
                        <?php if ($pending_count > 0): ?>
                            <span class="missions-badge"><?php echo $pending_count; ?></span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>

                <!-- ================= STUDENT NAVIGATION ================= -->
                <?php if (isStudent()): ?>
                    <a href="/lms/student/leaderboard.php" class="student-nav-link">
                        <i class="fas fa-trophy"></i><span>Leaderboard</span>
                    </a>
                    <a href="/lms/student/search_users.php" class="student-nav-link">
                        <i class="fas fa-search"></i><span>Cari Teman</span>
                    </a>
                    <a href="/lms/student/friends.php" class="student-nav-link">
                        <i class="fas fa-user-friends"></i><span>Teman</span>
                    </a>
                    <?php
                    // Get unread messages count for badge
                    $unread_count = 0;
                    try {
                        $stmtUnread = $pdo->prepare("SELECT COUNT(*) as unread FROM messages WHERE receiver_id = ? AND is_read = 0");
                        $stmtUnread->execute([$student_id]);
                        $unread_result = $stmtUnread->fetch();
                        $unread_count = $unread_result['unread'] ?? 0;
                    } catch (Exception $e) {
                    }
                    ?>
                    <a href="/lms/student/chat.php" class="student-nav-link" style="position: relative;">
                        <i class="fas fa-comments"></i><span>Chat</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="missions-badge"
                                style="position: absolute; top: 5px; right: 5px;"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <!-- ================= TEACHER NAVIGATION ================= -->
                <?php if (isTeacher()): ?>
                    <a href="/lms/teacher/dashboard.php"
                        class="header-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i> <span>Dashboard</span>
                    </a>
                    <a href="/lms/teacher/courses.php"
                        class="header-nav-link <?php echo (basename($_SERVER['PHP_SELF']) == 'courses.php' || basename($_SERVER['PHP_SELF']) == 'course_detail.php' || basename($_SERVER['PHP_SELF']) == 'enroll_students.php' || basename($_SERVER['PHP_SELF']) == 'attendance_detail.php') ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i> <span>Mata Pelajaran</span>
                    </a>
                    <a href="/lms/teacher/assignment_submissions.php"
                        class="header-nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'assignment_submissions.php' ? 'active' : ''; ?>">
                        <i class="fas fa-award"></i> <span>Nilai</span>
                    </a>
                <?php endif; ?>

                <!-- ================= USER AVATAR ================= -->
                <?php
                $profile_url = '/lms/student/profile.php';
                if (isTeacher()) {
                    $profile_url = '/lms/teacher/profile.php';
                } elseif (isAdmin()) {
                    $profile_url = '/lms/admin/profile.php';
                }

                // Fetch latest avatar from DB to ensure sync
                $header_avatar = null;
                if (isset($_SESSION['user_id'])) {
                    // Quick query to get avatar
                    try {
                        $stmtH = $pdo->prepare("SELECT avatar_url FROM users WHERE id = ?");
                        $stmtH->execute([$_SESSION['user_id']]);
                        $uH = $stmtH->fetch();
                        $header_avatar = $uH['avatar_url'] ?? null;
                    } catch (Exception $e) {
                        // ignore error in header to prevent breaking layout
                    }
                }
                ?>
                <a href="<?= $profile_url ?>" class="user-avatar" title="Profile" style="background: none; padding: 0;">
                    <?php
                    $header_img_src = $header_avatar;
                    if (empty($header_img_src)) {
                        $uName = urlencode($_SESSION['full_name'] ?? 'User');
                        $header_img_src = "https://ui-avatars.com/api/?name={$uName}&background=random&color=fff&size=128";
                    }
                    ?>
                    <img src="<?= htmlspecialchars($header_img_src) ?>" alt="Ava"
                        style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                </a>

                <!-- ================= LOGOUT ================= -->
                <a href="/lms/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
    </header>

    <!-- ===================== MISSIONS DROPDOWN ===================== -->
    <?php if (isStudent()): ?>
        <div class="dropdown-overlay" id="dropdownOverlay"></div>
        <div id="missionBox" class="missions-dropdown">
            <div class="missions-header">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <i class="fas fa-bell"></i>
                    <div>
                        <div style="font-size: 14px; font-weight: 800;">NOTIFIKASI</div>
                        <div class="progress"
                            style="height: 6px; width: 100px; background: #e3e6f0; border-radius: 10px; margin-top: 4px;">
                            <div class="progress-bar"
                                style="width: 65%; background: var(--primary-blue); border-radius: 10px;"></div>
                        </div>
                    </div>
                </div>
                <?php if (isStudent()): ?>
                    <?php
                    // Get student level for Quest Log
                    if (!isset($student_progress)) {
                        require_once __DIR__ . '/GamificationHelper.php';
                        GamificationHelper::init($pdo);
                        $student_progress = GamificationHelper::getStudentProgress($_SESSION['user_id']);
                    }
                    ?>
                    <div style="text-align: right;">
                        <div style="font-size: 16px; color: #d97706; font-weight: 800;">Level
                            <?= $student_progress['current_level'] ?>
                        </div>
                        <div style="font-size: 9px; color: #718096; font-weight: 700;">
                            <?= number_format($student_progress['total_xp']) ?> XP
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="missions-list">
                <?php if (empty($missions)): ?>
                    <div class="no-missions">
                        <i class="fas fa-ghost fa-2x mb-3" style="opacity: 0.2;"></i>
                        <p>No active quests found.<br>You are all caught up!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($missions as $m): ?>
                        <div class="mission-item mission-type-<?php echo $m['type']; ?>"
                            onclick="window.location.href='<?php echo $m['url']; ?>'">
                            <div class="mission-icon">
                                <?php echo $m['icon']; ?>
                            </div>
                            <div class="mission-content">
                                <div class="mission-title">
                                    <?php echo htmlspecialchars($m['title']); ?>
                                </div>
                                <div class="mission-desc">
                                    <?php echo htmlspecialchars($m['desc']); ?>
                                </div>
                                <?php if (isset($m['xp'])): ?>
                                    <div class="mission-xp">
                                        <i class="fas fa-star" style="font-size: 8px;"></i>
                                        <?php echo $m['xp']; ?> XP
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="mission-status <?php echo $m['status_class']; ?>">
                                <?php echo $m['status_text']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="padding: 15px; border-top: 1px solid #e3e6f0; text-align: center; background: #f8f9fc;">
                <a href="/lms/student/dashboard.php"
                    style="color: var(--primary-blue); font-size: 12px; text-decoration: none; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; display: block;">
                    Open Command Center <i class="fas fa-chevron-right ms-1"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuToggle = document.getElementById('menuToggle');
            const navItems = document.getElementById('navItems');
            const mobileOverlay = document.getElementById('mobileOverlay');

            // Toggle Mobile Menu
            if (menuToggle) {
                menuToggle.addEventListener('click', function () {
                    this.classList.toggle('active');
                    navItems.classList.toggle('active');
                    mobileOverlay.classList.toggle('active');
                });
            }

            // Close menu when clicking overlay
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', function () {
                    menuToggle.classList.remove('active');
                    navItems.classList.remove('active');
                    this.classList.remove('active');
                });
            }

            // Student Missions Logic
            const missionBtn = document.getElementById('missionBtn');
            const missionBox = document.getElementById('missionBox');
            const dropdownOverlay = document.getElementById('dropdownOverlay');

            if (missionBtn && missionBox) {
                missionBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const isVisible = missionBox.style.display === 'block';

                    if (!isVisible) {
                        missionBox.style.display = 'block';
                        if (dropdownOverlay) dropdownOverlay.style.display = 'block';
                    } else {
                        missionBox.style.display = 'none';
                        if (dropdownOverlay) dropdownOverlay.style.display = 'none';
                    }
                });

                if (dropdownOverlay) {
                    dropdownOverlay.addEventListener('click', function (e) {
                        e.stopPropagation();
                        missionBox.style.display = 'none';
                        this.style.display = 'none';
                    });
                }

                // Close dropdown when clicking outside
                document.addEventListener('click', function (e) {
                    if (missionBtn && !missionBtn.contains(e.target) && missionBox && !missionBox.contains(e.target)) {
                        missionBox.style.display = 'none';
                        if (dropdownOverlay) dropdownOverlay.style.display = 'none';
                    }
                });

                // Close dropdown on escape key
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        missionBox.style.display = 'none';
                        if (dropdownOverlay) dropdownOverlay.style.display = 'none';
                    }
                });
            }
        });
    </script>

</body>

</html>