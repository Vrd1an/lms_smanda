<?php
// keamanan dasar
if (!isset($_GET['file'])) {
    die("File tidak ditemukan.");
}

$file = $_GET['file'];

// cegah directory traversal
$file = str_replace(['../', '..\\'], '', $file);

$filepath = $file;

if (!file_exists($filepath)) {
    die("File tidak tersedia.");
}

$filename = basename($filepath);

// header paksa download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filepath));

readfile($filepath);
exit;
