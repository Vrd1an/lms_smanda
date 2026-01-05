<?php
require_once __DIR__ . '/../../config/database.php';

$sql = file_get_contents(__DIR__ . '/add_avatar_url.sql');

try {
    $pdo->exec($sql);
    echo "Migration successful!\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column already exists, migration skipped.\n"; // Idempotency
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}
?>