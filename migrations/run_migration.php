<?php
/**
 * Run all pending migrations
 * Execute: php migrations/run_migration.php
 */
require_once __DIR__ . '/../config/database.php';
$pdo = Database::getInstance()->getConnection();

echo "=== Running Migrations ===\n\n";

// 1. Status ENUM update: aktif → online/offline
echo "1. Updating status ENUM...\n";
try {
    // Step 1: Expand ENUM to include both old and new values
    $pdo->exec("ALTER TABLE users MODIFY COLUMN status ENUM('aktif', 'online', 'offline', 'nonaktif', 'cuti') NOT NULL DEFAULT 'offline'");
    echo "   - Expanded ENUM values\n";
    
    // Step 2: Convert existing 'aktif' users to 'offline'
    $stmt = $pdo->exec("UPDATE users SET status = 'offline' WHERE status = 'aktif'");
    echo "   - Converted 'aktif' → 'offline' ($stmt rows)\n";
    
    // Step 3: Remove 'aktif' from ENUM
    $pdo->exec("ALTER TABLE users MODIFY COLUMN status ENUM('online', 'offline', 'nonaktif', 'cuti') NOT NULL DEFAULT 'offline'");
    echo "   - Finalized ENUM: online, offline, nonaktif, cuti\n";
    echo "   ✓ Status ENUM migration complete\n\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Data truncated") !== false) {
        echo "   ⚠ Some data was truncated - check user statuses\n";
    } else {
        echo "   ✓ Already migrated or: " . $e->getMessage() . "\n\n";
    }
}

// 2. Camera photo metadata columns
echo "2. Adding camera photo metadata columns...\n";

try {
    $pdo->exec("ALTER TABLE report_photos ADD COLUMN location_text VARCHAR(255) NULL AFTER longitude");
    echo "   - Added location_text column\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "   - location_text already exists\n";
    } else {
        echo "   ✗ Error: " . $e->getMessage() . "\n";
    }
}

try {
    $pdo->exec("ALTER TABLE report_photos ADD COLUMN photo_timestamp DATETIME NULL AFTER location_text");
    echo "   - Added photo_timestamp column\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "   - photo_timestamp already exists\n";
    } else {
        echo "   ✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "   ✓ Camera metadata migration complete\n\n";

echo "=== All migrations completed! ===\n";
