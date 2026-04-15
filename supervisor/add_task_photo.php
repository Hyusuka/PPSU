<?php
require_once __DIR__ . '/../config/database.php';
$pdo = Database::getInstance()->getConnection();
try {
    $cols = $pdo->query("SHOW COLUMNS FROM schedules LIKE 'task_photo'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE schedules ADD COLUMN task_photo VARCHAR(255) NULL AFTER description");
        echo "task_photo column added successfully\n";
    } else {
        echo "task_photo column already exists\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
