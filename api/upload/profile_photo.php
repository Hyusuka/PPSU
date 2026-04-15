<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';
require_once '../../helpers/session.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error occurred.']);
    exit;
}

$file = $_FILES['photo'];
$userId = (int)$_SESSION['user_id'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file format. Only JPG, PNG, and WEBP are allowed.']);
    exit;
}

// Validate file size (max 2MB)
$maxSize = 2 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File size exceeds 2MB limit.']);
    exit;
}

// Prepare directories
$targetDir = __DIR__ . '/../../uploads/profiles/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

// Generate filename based on user id to overwrite previous ones and save space
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
if (empty($extension)) {
    $extension = ($mimeType === 'image/jpeg') ? 'jpg' : (($mimeType === 'image/webp') ? 'webp' : 'png');
}

$filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
$targetFile = $targetDir . $filename;
$dbPath = 'uploads/profiles/' . $filename;

try {
    $pdo = Database::getInstance()->getConnection();
    
    // Get old photo to delete it later
    $stmt = $pdo->prepare("SELECT photo_path FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $oldPhoto = $stmt->fetchColumn();

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        // Build the image path relative to root directory for viewing
        // Let's store local path or relative path. For PPSU, it seems `photo_path` can just be the filename or relative path.
        // I will use `../../uploads/profiles/filename` format or just `/uploads/profiles/filename`.
        $publicPath = '../../' . $dbPath;

        $stmt = $pdo->prepare("UPDATE users SET photo_path = :path WHERE id = :id");
        $stmt->execute([':path' => $publicPath, ':id' => $userId]);

        // Delete old photo if it exists and is local
        if ($oldPhoto && strpos($oldPhoto, 'uploads/profiles/') !== false) {
            $oldFileAbsolute = __DIR__ . '/../../' . str_replace('../../uploads/profiles/', 'uploads/profiles/', $oldPhoto);
            // Handling double ../ or similar
            if (file_exists($oldFileAbsolute)) {
                @unlink($oldFileAbsolute);
            }
        }

        // Update session
        $_SESSION['photo_path'] = $publicPath;

        echo json_encode([
            'success' => true, 
            'message' => 'Profile photo updated successfully',
            'photo_path' => $publicPath
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file']);
    }
} catch (Exception $e) {
    error_log("Upload Profile Photo Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error']);
}
