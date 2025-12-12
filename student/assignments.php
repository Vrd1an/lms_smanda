<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../../login.php');
    exit();
}

$student_id = $_SESSION['user_id'];

// Get assignments with submission status
$stmt = $pdo->prepare("
    SELECT a.*, c.title as course_title, s.id as submission_id, s.score, s.submitted_at 
    FROM assignments a 
    JOIN enrollments e ON a.course_id = e.course_id 
    JOIN courses c ON a.course_id = c.id 
    LEFT JOIN submissions s ON a.id = s.assignment_id AND s.student_id = e.student_id 
    WHERE e.student_id = ? 
    ORDER BY a.due_date
");
$stmt->execute([$student_id]);
$assignments = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="container">
    <h2>My Assignments</h2>
    
    <table class="table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Course</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Score</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignments as $assignment): ?>
            <tr>
                <td><?php echo $assignment['title']; ?></td>
                <td><?php echo $assignment['course_title']; ?></td>
                <td><?php echo date('M j, Y', strtotime($assignment['due_date'])); ?></td>
                <td>
                    <?php if ($assignment['submission_id']): ?>
                        <span class="badge badge-success">Submitted</span>
                    <?php elseif (strtotime($assignment['due_date']) < time()): ?>
                        <span class="badge badge-danger">Overdue</span>
                    <?php else: ?>
                        <span class="badge badge-warning">Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($assignment['submission_id'] && $assignment['score'] !== null): ?>
                        <?php echo $assignment['score']; ?>/<?php echo $assignment['max_score']; ?>
                    <?php elseif ($assignment['submission_id']): ?>
                        <span class="text-muted">Not graded</span>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($assignment['submission_id']): ?>
                        <a href="view_submission.php?id=<?php echo $assignment['submission_id']; ?>" class="btn btn-sm">View Submission</a>
                    <?php else: ?>
                        <a href="submit_assignment.php?assignment_id=<?php echo $assignment['id']; ?>" class="btn btn-sm">Submit</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>