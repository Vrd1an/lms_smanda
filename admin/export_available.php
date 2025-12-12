<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!isAdmin()) {
    header('Location: ../../login.php');
    exit();
}

$course_id = isset($_GET['course_id']) ? $_GET['course_id'] : null;
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$class_filter = isset($_GET['class_filter']) ? $_GET['class_filter'] : '';

if (!$course_id) {
    $_SESSION['error'] = "ID mata pelajaran tidak valid";
    header("Location: manage_courses.php");
    exit();
}

try {
    // Query untuk mendapatkan data siswa tersedia
    $sql = "
        SELECT u.full_name, u.nis, u.username, u.email, u.class
        FROM users u
        WHERE u.role = 'student' 
        AND u.id NOT IN (
            SELECT student_id FROM enrollments WHERE course_id = ?
        )
    ";
    
    $params = [$course_id];
    
    if (!empty($filter)) {
        $sql .= " AND (u.full_name LIKE ? OR u.nis LIKE ? OR u.username LIKE ?)";
        $search_term = "%$filter%";
        array_push($params, $search_term, $search_term, $search_term);
    }
    
    if (!empty($class_filter)) {
        $sql .= " AND u.class = ?";
        array_push($params, $class_filter);
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Buat spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set header kolom
    $sheet->setCellValue('A1', 'No');
    $sheet->setCellValue('B1', 'Nama Lengkap');
    $sheet->setCellValue('C1', 'NIS');
    $sheet->setCellValue('D1', 'Username');
    $sheet->setCellValue('E1', 'Email');
    $sheet->setCellValue('F1', 'Kelas');
    
    // Isi data
    $row = 2;
    foreach ($students as $index => $student) {
        $sheet->setCellValue('A'.$row, $index + 1);
        $sheet->setCellValue('B'.$row, $student['full_name']);
        $sheet->setCellValue('C'.$row, $student['nis'] ?? '-');
        $sheet->setCellValue('D'.$row, $student['username']);
        $sheet->setCellValue('E'.$row, $student['email']);
        $sheet->setCellValue('F'.$row, $student['class'] ?? '-');
        $row++;
    }
    
    // Format header
    $sheet->getStyle('A1:F1')->getFont()->setBold(true);
    $sheet->getStyle('A1:F1')->getFill()
          ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
          ->getStartColor()->setARGB('FFDDDDDD');
    
    // Auto size kolom
    foreach (range('A','F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Set header untuk download
    $filename = "siswa_tersedia_" . date('Y-m-d') . ".xlsx";
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error exporting file: " . $e->getMessage());
}