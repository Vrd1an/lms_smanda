<?php
// test_spreadsheet.php — tempatkan di folder admin
$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    die("ERROR: vendor/autoload.php tidak ditemukan di: $autoload");
}
require_once $autoload;

echo "autoload ok<br>";
echo "PHP version: " . PHP_VERSION . "<br>";
echo "ZipArchive exists? ";
var_export(class_exists('ZipArchive'));
echo "<br>";

try {
    $s = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $s->getActiveSheet()->setCellValue('A1', 'Hello XLSX');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($s);
    echo "Spreadsheet + Xlsx writer OK";
} catch (Throwable $e) {
    echo "ERROR: " . get_class($e) . " - " . $e->getMessage();
}
