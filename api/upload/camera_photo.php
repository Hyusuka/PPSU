<?php
/**
 * Camera Photo Upload API
 * Receives base64 photo from camera capture + location metadata
 * Saves to folder and returns file path
 */
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'petugas') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    // Read JSON body
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['photo'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No photo data provided']);
        exit;
    }
    
    $photoData = $input['photo'];
    $type = $input['type'] ?? 'unknown'; // before or after
    $latitude = $input['latitude'] ?? null;
    $longitude = $input['longitude'] ?? null;
    $locationText = $input['location_text'] ?? '';
    $timestamp = $input['timestamp'] ?? date('Y-m-d H:i:s');
    $userId = $_SESSION['user_id'];
    
    // Validate type
    if (!in_array($type, ['before', 'after'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid photo type']);
        exit;
    }
    
    // Decode base64
    // Remove data URI prefix if present
    if (preg_match('/^data:image\/\w+;base64,/', $photoData)) {
        $photoData = preg_replace('/^data:image\/\w+;base64,/', '', $photoData);
    }
    $photoData = str_replace(' ', '+', $photoData);
    $decodedImage = base64_decode($photoData);
    
    if ($decodedImage === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid base64 data']);
        exit;
    }
    
    // Check size (max 10MB decoded)
    if (strlen($decodedImage) > 10 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Photo too large']);
        exit;
    }
    
    // Upload directory
    $dateDir = date('Ymd');
    $uploadDir = __DIR__ . '/../../public/uploads/reports/' . $dateDir;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    
    // Generate filename
    $filename = "camera_{$type}_{$userId}_" . time() . '_' . mt_rand(1000, 9999) . '.jpg';
    $destination = $uploadDir . '/' . $filename;
    
    // Create image from decoded data
    $srcImage = imagecreatefromstring($decodedImage);
    if (!$srcImage) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid image data']);
        exit;
    }
    
    // Resize max 1200px (same as existing logic)
    $origW = imagesx($srcImage);
    $origH = imagesy($srcImage);
    $maxSize = 1200;
    
    if ($origW > $maxSize || $origH > $maxSize) {
        if ($origW > $origH) {
            $newW = $maxSize;
            $newH = (int)($origH * $maxSize / $origW);
        } else {
            $newH = $maxSize;
            $newW = (int)($origW * $maxSize / $origH);
        }
    } else {
        $newW = $origW;
        $newH = $origH;
    }
    
    $canvas = imagecreatetruecolor($newW, $newH);
    imagecopyresampled($canvas, $srcImage, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
    imagedestroy($srcImage);
    
    // Draw timestamp/location overlay on the image (server-side stamp)
    $overlayColor = imagecolorallocatealpha($canvas, 0, 0, 0, 60); // semi-transparent black
    $textColor = imagecolorallocate($canvas, 255, 255, 255);
    $shadowColor = imagecolorallocate($canvas, 0, 0, 0);
    
    // Overlay background bar at bottom
    $barHeight = 70;
    $barY = $newH - $barHeight;
    imagefilledrectangle($canvas, 0, $barY, $newW, $newH, $overlayColor);
    
    // Format timestamp for display
    $displayTimestamp = date('d/m/Y H:i:s', strtotime($timestamp));
    $displayLocation = !empty($locationText) ? $locationText : 'Lokasi tidak tersedia';
    $displayCoords = ($latitude && $longitude) 
        ? sprintf('%.6f, %.6f', (float)$latitude, (float)$longitude) 
        : 'Koordinat tidak tersedia';
    
    // Draw text with shadow for readability
    $fontSize = 3; // Built-in font size (1-5)
    
    // Line 1: Timestamp
    $line1 = $displayTimestamp;
    imagestring($canvas, $fontSize, 9, $barY + 6, $line1, $shadowColor);
    imagestring($canvas, $fontSize, 8, $barY + 5, $line1, $textColor);
    
    // Line 2: Location
    $line2 = $displayLocation;
    // Truncate if too long
    if (strlen($line2) > 50) {
        $line2 = substr($line2, 0, 47) . '...';
    }
    imagestring($canvas, $fontSize, 9, $barY + 25, $line2, $shadowColor);
    imagestring($canvas, $fontSize, 8, $barY + 24, $line2, $textColor);
    
    // Line 3: Coordinates
    $line3 = 'GPS: ' . $displayCoords;
    imagestring($canvas, $fontSize, 9, $barY + 45, $line3, $shadowColor);
    imagestring($canvas, $fontSize, 8, $barY + 44, $line3, $textColor);
    
    // Save as JPEG
    if (!imagejpeg($canvas, $destination, 85)) {
        imagedestroy($canvas);
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save image']);
        exit;
    }
    
    imagedestroy($canvas);
    
    // Return relative path
    $relativePath = 'reports/' . $dateDir . '/' . $filename;
    
    echo json_encode([
        'success' => true,
        'filename' => $filename,
        'path' => $relativePath,
        'url' => '/public/uploads/' . $relativePath,
        'metadata' => [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_text' => $locationText,
            'timestamp' => $timestamp
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Camera Photo Upload Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error: ' . $e->getMessage()]);
}
