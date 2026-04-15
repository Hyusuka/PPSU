<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/supervisor/controllers/SupervisorController.php';

try {
    $controller = new SupervisorController();
    $result = $controller->getPetugasListDynamic([], 2); // Assuming supervisor ID is 2 or similar
    var_dump($result);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
