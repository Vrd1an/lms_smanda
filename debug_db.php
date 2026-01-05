<?php
require_once 'config/database.php';
echo "--- attendances ---\n";
$stmt = $pdo->query('DESCRIBE attendances');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "Field: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Default: {$row['Default']}\n";
}
echo "\n--- attendance_records ---\n";
$stmt = $pdo->query('DESCRIBE attendance_records');
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "Field: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Default: {$row['Default']}\n";
}
?>