<?php
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();

try {
    $pdo->exec("ALTER TABLE schedules ADD COLUMN location_name VARCHAR(255) NULL AFTER zone_id");
    echo "Added location_name to schedules.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
