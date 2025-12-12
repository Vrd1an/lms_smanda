<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: /login.php');
    exit();
}

// Get counts for teacher dashboard
$teacher_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM courses WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$course_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) as total FROM enrollments 
                      WHERE course_id IN (SELECT id FROM courses WHERE teacher_id = ?)");
$stmt->execute([$teacher_id]);
$student_count = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM assignments 
                      WHERE course_id IN (SELECT id FROM courses WHERE teacher_id = ?)");
$stmt->execute([$teacher_id]);
$assignment_count = $stmt->fetch()['total'];

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="icon" href="https://ucarecdn.com/6435094b-15ca-4660-998f-3c27eefcdca4/logoremovebgpreview.png" type="image/png">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --accent-color: #f6c23e;
            --dark-color: #5a5c69;
            --light-color: #f8f9fc;
        }
        
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fc;
            color: #333;
            line-height: 1.6;
        }
        
        .dashboard {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .dashboard-header h2 {
            font-size: 1.75rem;
            color: var(--dark-color);
            font-weight: 700;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 0.25rem;
        }
        
        .stat-card.courses::before {
            background-color: var(--primary-color);
        }
        
        .stat-card.students::before {
            background-color: var(--secondary-color);
        }
        
        .stat-card.assignments::before {
            background-color: var(--accent-color);
        }
        
        .stat-card h3 {
            color: var(--dark-color);
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        
        .stat-card p {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        
        .stat-info {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 0.5rem;
        }
        
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            font-weight: 700;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1.5rem 0 rgba(58, 59, 69, 0.2);
            color: var(--primary-color);
        }
        
        .btn i {
            margin-right: 0.5rem;
            font-size: 1.25rem;
        }
        
        @media (max-width: 768px) {
            .stats {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <h2><i class="fas fa-chalkboard-teacher"></i> Teacher Dashboard</h2>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card courses">
                <h3><i class="fas fa-book-open"></i> My Courses</h3>
                <p><?php echo $course_count; ?></p>
                <p class="stat-info">Courses you're teaching</p>
            </div>
            <div class="stat-card students">
                <h3><i class="fas fa-user-graduate"></i> Students</h3>
                <p><?php echo $student_count; ?></p>
                <p class="stat-info">Students in your courses</p>
            </div>
            <div class="stat-card assignments">
                <h3><i class="fas fa-tasks"></i> Assignments</h3>
                <p><?php echo $assignment_count; ?></p>
                <p class="stat-info">Assignments created</p>
            </div>
        </div>
        
        <div class="quick-links">
            <a href="courses.php" class="btn">
                <i class="fas fa-book"></i> My Courses
            </a>
            <a href="assignments.php" class="btn">
                <i class="fas fa-tasks"></i> Manage Assignments
            </a>
            <a href="grades.php" class="btn">
                <i class="fas fa-graduation-cap"></i> Grade Submissions
            </a>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>