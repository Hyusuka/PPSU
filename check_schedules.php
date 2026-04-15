<?php
require_once __DIR__ . '/config/database.php';
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->query("SHOW COLUMNS FROM schedules");
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
$output = "";
foreach($cols as $c) {
    $output .= str_pad($c['Field'], 20) . " | " . $c['Type'] . "\n";
}
file_put_contents(__DIR__ . '/schedules_schema.txt', $output);
echo "Written to schedules_schema.txt\n";
