<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../../login.php');
    exit();
}

// Get counts for student dashboard
$student_id = $_SESSION['user_id'];

try {
    // Count enrolled courses
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM enrollments WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $course_count = $stmt->fetch()['total'];

    // Count assignments in enrolled courses
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM assignments 
                          WHERE course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?)");
    $stmt->execute([$student_id]);
    $assignment_count = $stmt->fetch()['total'];

    // Count submitted assignments
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM submissions 
                          WHERE student_id = ? AND submission_date IS NOT NULL");
    $stmt->execute([$student_id]);
    $submitted_count = $stmt->fetch()['total'];

} catch (PDOException $e) {
    // Handle database errors
    error_log("Database error: " . $e->getMessage());
    $course_count = 0;
    $assignment_count = 0;
    $submitted_count = 0;
}

require_once '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
        
        .stat-card.assignments::before {
            background-color: var(--secondary-color);
        }
        
        .stat-card.submissions::before {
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
            <h2><i class="fas fa-user-graduate"></i> Student Dashboard</h2>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card courses">
                <h3><i class="fas fa-book-open"></i> My Courses</h3>
                <p><?php echo htmlspecialchars($course_count); ?></p>
                <p class="stat-info">Courses you're enrolled in</p>
            </div>
            <div class="stat-card assignments">
                <h3><i class="fas fa-tasks"></i> Assignments</h3>
                <p><?php echo htmlspecialchars($assignment_count); ?></p>
                <p class="stat-info">Total assignments</p>
            </div>
            <div class="stat-card submissions">
                <h3><i class="fas fa-check-circle"></i> Submitted</h3>
                <p><?php echo htmlspecialchars($submitted_count); ?></p>
                <p class="stat-info">Assignments completed</p>
            </div>
        </div>
        
        <div class="quick-links">
            <a href="courses.php" class="btn">
                <i class="fas fa-book"></i> My Courses
            </a>
            <a href="assignments.php" class="btn">
                <i class="fas fa-tasks"></i> View Assignments
            </a>
            <a href="grades.php" class="btn">
                <i class="fas fa-chart-line"></i> View Grades
            </a>
        </div>
    </div>

    <?php require_once '../includes/footer.php'; ?>
</body>
</html>