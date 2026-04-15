<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Get the first supervisor
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'supervisor' LIMIT 1");
    $supervisor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($supervisor) {
        $sup_id = $supervisor['id'];
        
        // Ensure a group exists for this supervisor
        $stmt = $pdo->prepare("SELECT id FROM `groups` WHERE supervisor_id = ? LIMIT 1");
        $stmt->execute([$sup_id]);
        $group = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$group) {
            $stmt = $pdo->prepare("INSERT INTO `groups` (name, supervisor_id) VALUES (?, ?)");
            $stmt->execute(['Grup ' . $supervisor['name'], $sup_id]);
            $group_id = $pdo->lastInsertId();
            echo "Group created with ID: $group_id.\n";
        } else {
            $group_id = $group['id'];
            echo "Group already exists with ID: $group_id.\n";
        }
        
        // Update all petugas without a group to this group
        $stmt = $pdo->prepare("UPDATE users SET group_id = ? WHERE role = 'petugas' AND group_id IS NULL");
        $stmt->execute([$group_id]);
        $affected = $stmt->rowCount();
        
        echo "Updated $affected petugas to be in group $group_id.\n";
    } else {
        echo "No supervisor found.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
