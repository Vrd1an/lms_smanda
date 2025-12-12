<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unenroll_students'])) {
    $course_id = $_POST['course_id'];
    $student_ids = $_POST['student_ids'] ?? [];

    if (empty($student_ids)) {
        $_SESSION['error'] = "Tidak ada siswa yang dipilih";
        header("Location: view_course.php?id=$course_id");
        exit();
    }

    try {
        // Prepare the SQL statement
        $placeholders = implode(',', array_fill(0, count($student_ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE course_id = ? AND student_id IN ($placeholders)");
        
        // Combine course_id and student_ids for binding
        $params = array_merge([$course_id], $student_ids);
        
        // Execute the query
        $stmt->execute($params);

        $_SESSION['success'] = "Berhasil menghapus " . count($student_ids) . " siswa dari mata pelajaran";
        header("Location: view_course.php?id=$course_id");
        exit();

    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus siswa: " . $e->getMessage();
        header("Location: view_course.php?id=$course_id");
        exit();
    }
} else {
    header("Location: manage_courses.php");
    exit();
}