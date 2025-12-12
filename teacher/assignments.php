<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isTeacher()) {
    header('Location: ../../login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get assignments for teacher's courses
$stmt = $pdo->prepare("
    SELECT a.*, c.title as course_title 
    FROM assignments a 
    JOIN courses c ON a.course_id = c.id 
    WHERE c.teacher_id = ?
    ORDER BY a.due_date
");
// $stmt->execute([$teacher_id]);
$assignments = $stmt->fetchAll();

// Handle assignment deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: assignments.php');
    exit();
}

require_once '../includes/header.php';
?>

<div class="container">
    <h2>Manage Assignments</h2>
    <a href="add_assignment.php" class="btn">Add New Assignment</a>
    
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Course</th>
                <th>Due Date</th>
                <th>Max Score</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignments as $assignment): ?>
            <tr>
                <td><?php echo $assignment['title']; ?></td>
                <td><?php echo $assignment['course_title']; ?></td>
                <td><?php echo date('M j, Y', strtotime($assignment['due_date'])); ?></td>
                <td><?php echo $assignment['max_score']; ?></td>
                <td>
                    <a href="edit_assignment.php?id=<?php echo $assignment['id']; ?>" class="btn btn-sm">Edit</a>
                    <a href="assignments.php?delete=<?php echo $assignment['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                    <a href="view_submissions.php?assignment_id=<?php echo $assignment['id']; ?>" class="btn btn-sm">Submissions</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>