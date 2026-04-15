<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';
require_once '../../petugas/controllers/PetugasController.php';

// Cek autentikasi petugas
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'petugas') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Ambil input JSON
$input = json_decode(file_get_contents('php://input'), true);
$scheduleId = $input['schedule_id'] ?? null;
$workStatus = $input['work_status'] ?? null;

if (!$scheduleId || !$workStatus) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

$validStatuses = ['belum_mulai', 'otw', 'sedang_mengerjakan'];
if (!in_array($workStatus, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
    exit;
}

$userId = $_SESSION['user_id'];
$controller = new PetugasController();
$result = $controller->updateScheduleWorkStatus($userId, $scheduleId, $workStatus);

echo json_encode($result);
