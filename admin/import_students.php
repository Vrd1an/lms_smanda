<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['course_id'])) {
    $_SESSION['error'] = "Permintaan tidak valid";
    header("Location: manage_courses.php");
    exit();
}

$course_id = $_POST['course_id'];

if (empty($_FILES['excel_file']['name'])) {
    $_SESSION['error'] = "Silakan pilih file Excel";
    header("Location: view_course.php?id=$course_id");
    exit();
}

$file_ext = pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION);
if (!in_array(strtolower($file_ext), ['xlsx', 'xls'])) {
    $_SESSION['error'] = "Format file harus Excel (.xlsx, .xls)";
    header("Location: view_course.php?id=$course_id");
    exit();
}

try {
    // Upload file sementara
    $file_path = '../uploads/temp_' . time() . '.' . $file_ext;
    move_uploaded_file($_FILES['excel_file']['tmp_name'], $file_path);
    
    // Load file Excel
    $spreadsheet = IOFactory::load($file_path);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();
    
    // Hapus header
    array_shift($rows);
    
    // Validasi dan proses data
    $success_count = 0;
    $error_messages = [];
    
    $pdo->beginTransaction();
    
    foreach ($rows as $index => $row) {
        $nis = $row[2] ?? null; // Kolom NIS (indeks 2)
        
        if (empty($nis)) {
            $error_messages[] = "Baris " . ($index + 2) . ": NIS tidak boleh kosong";
            continue;
        }
        
        // Cari siswa berdasarkan NIS
        $stmt = $pdo->prepare("SELECT id FROM users WHERE nis = ? AND role = 'student'");
        $stmt->execute([$nis]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            $error_messages[] = "Baris " . ($index + 2) . ": Siswa dengan NIS $nis tidak ditemukan";
            continue;
        }
        
        // Cek apakah sudah terdaftar
        $stmt = $pdo->prepare("SELECT id FROM enrollments WHERE course_id = ? AND student_id = ?");
        $stmt->execute([$course_id, $student['id']]);
        
        if ($stmt->fetch()) {
            $error_messages[] = "Baris " . ($index + 2) . ": Siswa dengan NIS $nis sudah terdaftar";
            continue;
        }
        
        // Tambahkan ke enrollments
        $stmt = $pdo->prepare("INSERT INTO enrollments (course_id, student_id, enrolled_at) VALUES (?, ?, NOW())");
        if ($stmt->execute([$course_id, $student['id']])) {
            $success_count++;
        } else {
            $error_messages[] = "Baris " . ($index + 2) . ": Gagal mendaftarkan siswa";
        }
    }
    
    $pdo->commit();
    unlink($file_path); // Hapus file temp
    
    // Set pesan hasil
    if ($success_count > 0) {
        $_SESSION['success'] = "Berhasil mengimpor $success_count siswa";
    }
    
    if (!empty($error_messages)) {
        $_SESSION['import_errors'] = $error_messages;
    }
    
    header("Location: view_course.php?id=$course_id");
    exit();

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($file_path) && file_exists($file_path)) {
        unlink($file_path);
    }
    $_SESSION['error'] = "Error mengimpor data: " . $e->getMessage();
    header("Location: view_course.php?id=$course_id");
    exit();
}