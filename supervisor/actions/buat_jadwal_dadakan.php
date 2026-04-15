<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
require_once '../../admin/controllers/JadwalController.php';

enforce_session(['supervisor']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../views/buat_jadwal.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();
$scheduleController = new ScheduleController();

$supId = $_SESSION['user_id'];
$userId = (int)($_POST['user_id'] ?? 0);
$taskPhoto = $_FILES['task_photo'] ?? null;
$description = trim($_POST['description'] ?? '');
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
$locationName = $_POST['location_name'] ?? 'Lokasi Dadakan';
$zoneId = (int)($_POST['zone_id'] ?? 0);

// Validate user_id represents a petugas inside this supervisor's group
$stmt = $pdo->prepare("SELECT u.id, u.status FROM users u INNER JOIN `groups` g ON u.group_id = g.id WHERE u.id = :uid AND g.supervisor_id = :sid");
$stmt->execute([':uid' => $userId, ':sid' => $supId]);
$petugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$petugas) {
    header("Location: ../views/buat_jadwal.php?error=" . urlencode("Petugas tidak valid atau bukan dari group Anda."));
    exit;
}

if ($petugas['status'] === 'cuti') {
    header("Location: ../views/buat_jadwal.php?error=" . urlencode("Petugas saat ini sedang cuti."));
    exit;
}

if (!$taskPhoto || $taskPhoto['error'] !== UPLOAD_ERR_OK) {
    header("Location: ../views/buat_jadwal.php?error=" . urlencode("Foto tugas wajib diunggah/diambil."));
    exit;
}

// Find nearest zone if zone_id is not set
if (!$zoneId && $latitude && $longitude) {
    $zStmt = $pdo->prepare("
        SELECT id,
               (6371000 * ACOS(
                   COS(RADIANS(:lat1)) * COS(RADIANS(latitude)) *
                   COS(RADIANS(longitude) - RADIANS(:lng1)) +
                   SIN(RADIANS(:lat2)) * SIN(RADIANS(latitude))
               )) AS dist
        FROM zones
        WHERE latitude IS NOT NULL AND longitude IS NOT NULL
        ORDER BY dist ASC
        LIMIT 1
    ");
    $zStmt->execute([':lat1' => $latitude, ':lng1' => $longitude, ':lat2' => $latitude]);
    $nearest = $zStmt->fetch(PDO::FETCH_ASSOC);
    if ($nearest) {
        $zoneId = (int)$nearest['id'];
    }
}

if (!$zoneId) {
    // If absolutely no zone found, fallback to the first zone (edge case)
    $stmtFallback = $pdo->query("SELECT id FROM zones LIMIT 1");
    $zoneId = $stmtFallback->fetchColumn() ?: 1;
}

// Process Photo Upload
$uploadDir = '../../public/uploads/tasks/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$fileExt = strtolower(pathinfo($taskPhoto['name'], PATHINFO_EXTENSION));
$allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
if (!in_array($fileExt, $allowedExts)) {
    header("Location: ../views/buat_jadwal.php?error=" . urlencode("Format foto tidak didukung (harus JPG/PNG/WEBP)."));
    exit;
}

$newFileName = 'task_' . time() . '_' . $userId . '.' . $fileExt;
$destination = $uploadDir . $newFileName;

if (!move_uploaded_file($taskPhoto['tmp_name'], $destination)) {
    header("Location: ../views/buat_jadwal.php?error=" . urlencode("Gagal mengunggah foto tugas."));
    exit;
}

// Prepare schedule data (quick schedule is active right now)
$currentH = (int)date('H');
$data = [
    'user_id' => $userId,
    'zone_id' => $zoneId,
    'work_date' => date('Y-m-d'),
    // Start time is now, end time is 4 hours later (standard impromptu shift)
    'start_time' => date('H:i', strtotime(date('H:i') . ' - 5 minutes')),
    'end_time' => date('H:i', strtotime('+4 hours')),
    'shift_type' => 'dadakan',
    'day_type' => 'workday',
    'description' => "[DADAKAN] " . $description,
    'latitude' => $latitude,
    'longitude' => $longitude,
    'location_name' => $locationName
];

// Reusing existing admin JadwalController method to create the base schedule
$result = $scheduleController->createSchedule($data);

if (!empty($result['success'])) {
    $scheduleId = $result['schedule_id'];
    
    // Update the task_photo field
    $stmt = $pdo->prepare("UPDATE schedules SET task_photo = :photo WHERE id = :id");
    $stmt->execute([':photo' => 'tasks/' . $newFileName, ':id' => $scheduleId]);
    
    // Log
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity, ip_address) VALUES (?, ?, ?)");
    $logStmt->execute([$supId, "Supervisor membuat jadwal dadakan ID: $scheduleId untuk Petugas ID: $userId", $_SERVER['REMOTE_ADDR']]);

    header("Location: ../views/buat_jadwal.php?success=1");
    exit;
} else {
    $errorMsg = $result['errors']['system'] ?? $result['errors']['schedule'] ?? 'Gagal membuat jadwal.';
    header("Location: ../views/buat_jadwal.php?error=" . urlencode($errorMsg));
    exit;
}
