<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_students'])) {
    $course_id = $_POST['course_id'];
    $student_ids = $_POST['student_ids'] ?? [];

    try {
        $pdo->beginTransaction();
        
        foreach ($student_ids as $student_id) {
            // Check if enrollment already exists
            $stmt = $pdo->prepare("SELECT * FROM enrollments WHERE course_id = ? AND student_id = ?");
            $stmt->execute([$course_id, $student_id]);
            
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)");
                $stmt->execute([$course_id, $student_id]);
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = "Siswa berhasil ditambahkan ke mata pelajaran";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Gagal menambahkan siswa: " . $e->getMessage();
    }
    
    header("Location: view_course.php?id=$course_id");
    exit();
}

header("Location: manage_courses.php");
exit();
?>