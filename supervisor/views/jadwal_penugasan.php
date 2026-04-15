<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
enforce_session(['supervisor']);

$brandSub = "Kelurahan Sunter Jaya";
$admName  = $_SESSION['name'] ?? 'Supervisor';
$admNip   = $_SESSION['nip'] ?? 'SPV001';
$supervisorId = $_SESSION['user_id'] ?? 0;

$pdo = Database::getInstance()->getConnection();
$filter = $_GET['filter'] ?? 'nama';

// =============== GET SUPERVISOR'S GROUP ===============
$supervisorGroupId = null;
try {
    $grpStmt = $pdo->prepare("SELECT id FROM `groups` WHERE supervisor_id = :sup_id LIMIT 1");
    $grpStmt->execute([':sup_id' => $supervisorId]);
    $grpResult = $grpStmt->fetch(PDO::FETCH_ASSOC);
    if ($grpResult) {
        $supervisorGroupId = $grpResult['id'];
    }
} catch (Exception $e) {
    // Supervisor has no group
}

$orderSql = "ORDER BY u.name ASC";
if ($filter === 'rw')      $orderSql = "ORDER BY z.rw_code ASC, u.name ASC";
if ($filter === 'tanggal') $orderSql = "ORDER BY s.work_date DESC, s.start_time ASC";
if ($filter === 'shift')   $orderSql = "ORDER BY s.start_time ASC";

// Build group filter condition
$groupCondition = "";
$groupParams = [];
if ($supervisorGroupId) {
    $groupCondition = " AND u.group_id = :group_id ";
    $groupParams[':group_id'] = $supervisorGroupId;
} else {
    $groupCondition = " AND 1 = 0 "; // No group, show nothing
}

try {
    $stmt = $pdo->prepare("
        SELECT
            s.id,
            u.name AS petugas_name,
            u.nip,
            DATE_FORMAT(s.work_date, '%d %b %Y') AS tanggal,
            DAYNAME(s.work_date) AS hari,
            CONCAT(DATE_FORMAT(s.shift_start, '%H:%i'), ' - ', DATE_FORMAT(s.shift_end, '%H:%i')) AS shift,
            s.shift_start as start_time,
            s.shift_end as end_time,
            z.rw_code,
            COALESCE(s.location_name, z.name) as zona_name,
            s.description,
            s.latitude as schedule_lat,
            s.longitude as schedule_lng,
            CASE 
                WHEN s.work_date < CURRENT_DATE THEN 'completed'
                WHEN s.work_date = CURRENT_DATE AND s.shift_end < CURRENT_TIME THEN 'completed'
                WHEN s.work_date = CURRENT_DATE AND s.shift_start <= CURRENT_TIME AND s.shift_end >= CURRENT_TIME THEN 'active'
                ELSE 'upcoming'
            END as status,
            s.work_status
        FROM schedules s
        JOIN users u ON u.id = s.user_id
        JOIN zones z ON z.id = s.zone_id
        WHERE u.role = 'petugas' 
          AND s.work_date >= DATE_SUB(CURRENT_DATE, INTERVAL 1 DAY)
          $groupCondition
        $orderSql
    ");
    $stmt->execute($groupParams);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $data = [];
}

$todayCount = count($data);

function safeText($t){ return htmlspecialchars($t??'', ENT_QUOTES, 'UTF-8'); }

function formatHari($hari) {
    $hariMap = ['Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu','Sunday'=>'Minggu'];
    return $hariMap[trim($hari)] ?? $hari;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Petugas - Supervisor</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/jadwal_penugasan.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<div class="layout">

<?php $activePage = 'jadwal_penugasan'; ?>
<?php require_once '../../supervisor/components/sidebar.php'; ?>

<main class="content">

<header class="header">
    <h1 class="page-title">Monitoring Jadwal</h1>
    <div class="header-right">
        <div class="date-badge">
            <i class="fas fa-calendar-alt"></i> <?php echo date('d F Y'); ?>
        </div>
    </div>
</header>

<div class="title-center">MONITORING PENUGASAN</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card total">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <h3><?php echo $todayCount; ?></h3>
            <p>Total Jadwal</p>
        </div>
    </div>
    <?php
    $active = 0; $otw = 0; $mengerjakan = 0; $selesai = 0;
    foreach ($data as $row) {
        if($row['status'] == 'active') $active++;
        if($row['work_status'] == 'otw') $otw++;
        if($row['work_status'] == 'sedang_mengerjakan') $mengerjakan++;
        if($row['work_status'] == 'sudah_melapor' || $row['work_status'] == 'selesai') $selesai++;
    }
    ?>
    <div class="stat-card active">
        <div class="stat-icon"><i class="fas fa-running"></i></div>
        <div class="stat-info">
            <h3><?php echo $active; ?></h3>
            <p>Shift Aktif</p>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #f59e0b;">
        <div class="stat-icon" style="background:#fef3c7;color:#d97706;"><i class="fas fa-car"></i></div>
        <div class="stat-info">
            <h3><?php echo $otw; ?></h3>
            <p>Sedang OTW</p>
        </div>
    </div>
    <div class="stat-card" style="border-left: 4px solid #10b981;">
        <div class="stat-icon" style="background:#d1fae5;color:#059669;"><i class="fas fa-tools"></i></div>
        <div class="stat-info">
            <h3><?php echo $mengerjakan; ?></h3>
            <p>Mengerjakan</p>
        </div>
    </div>
    <div class="stat-card completed">
        <div class="stat-icon" style="background:#dbeafe;color:#2563eb;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <h3><?php echo $selesai; ?></h3>
            <p>Selesai</p>
        </div>
    </div>
</div>

<!-- Main Content -->
<section class="schedule-section">
    <div class="toolbar">
        <h4 class="toolbar-title"><i class="fas fa-list-alt"></i> Daftar Penugasan</h4>
        <div class="toolbar-actions">
            <select id="filterSelect" class="filter-select" onchange="applyFilter()">
                <option value="nama" <?= $filter==='nama'?'selected':'' ?>>Urutkan: Nama</option>
                <option value="rw" <?= $filter==='rw'?'selected':'' ?>>Urutkan: RW/Zona</option>
                <option value="shift" <?= $filter==='shift'?'selected':'' ?>>Urutkan: Shift</option>
            </select>
            <button class="btn-refresh" onclick="location.reload()"><i class="fas fa-sync"></i></button>
        </div>
    </div>
    
    <div class="table-responsive">
        <?php if ($todayCount === 0): ?>
            <div class="empty-view">
                <i class="fas fa-calendar-day"></i>
                <p>Tidak ada jadwal penugasan aktif hari ini.</p>
            </div>
        <?php else: ?>
            <table class="sv-jadwal-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Petugas</th>
                        <th><i class="fas fa-calendar"></i> Tanggal</th>
                        <th><i class="fas fa-clock"></i> Shift</th>
                        <th><i class="fas fa-map-marker-alt"></i> Deskripsi Tugas</th>
                        <th><i class="fas fa-info-circle"></i> Status Shift</th>
                        <th><i class="fas fa-tasks"></i> Status Kerja</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): 
                        $st = $row['status'];
                        $stClass = $st === 'active' ? 'st-active' : ($st === 'completed' ? 'st-done' : 'st-wait');
                        $stText = $st === 'active' ? 'Aktif' : ($st === 'completed' ? 'Selesai' : 'Menunggu');
                        
                        $wSt = $row['work_status'] ?? 'belum_mulai';
                        $wStClass = '';
                        $wStText = '';
                        $wStIcon = '';
                        switch ($wSt) {
                            case 'sedang_mengerjakan':
                                $wStClass = 'background:#22c55e;color:white;';
                                $wStText = 'Sedang Mengerjakan';
                                $wStIcon = '<span style="display:inline-block;width:8px;height:8px;background:#fff;border-radius:50%;margin-right:4px;"></span>';
                                break;
                            case 'otw':
                                $wStClass = 'background:#f59e0b;color:white;';
                                $wStText = 'OTW ke Tujuan';
                                $wStIcon = '<i class="fas fa-car" style="margin-right:4px;"></i>';
                                break;
                            case 'sudah_melapor':
                                $wStClass = 'background:#0ea5e9;color:white;';
                                $wStText = 'Sudah Melapor';
                                $wStIcon = '<i class="fas fa-file-signature" style="margin-right:4px;"></i>';
                                break;
                            case 'selesai':
                                $wStClass = 'background:#3b82f6;color:white;';
                                $wStText = 'Selesai Mengerjakan';
                                $wStIcon = '<i class="fas fa-check" style="margin-right:4px;"></i>';
                                break;
                            default:
                                $wStClass = 'background:#94a3b8;color:white;';
                                $wStText = 'Belum Mulai';
                                $wStIcon = '<i class="fas fa-clock" style="margin-right:4px;"></i>';
                                break;
                        }
                    ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= safeText($row['petugas_name']) ?></div>
                                <div class="fw-light small text-muted"><?= safeText($row['nip']) ?></div>
                            </td>
                            <td>
                                <div><?= safeText($row['tanggal']) ?></div>
                                <div class="small-badge"><?= formatHari($row['hari']) ?></div>
                            </td>
                            <td>
                                <div class="shift-box">
                                    <i class="far fa-clock"></i> <?= safeText($row['shift']) ?>
                                </div>
                            </td>
                            <td>
                                <div class="zone-box">
                                    <div style="font-weight:600; color:#1e293b; margin-bottom:2px;"><?= safeText($row['zona_name']) ?></div>
                                    <?php if (!empty($row['description'])): ?>
                                        <div style="font-size:12px; color:#64748b; margin-bottom:4px;"><?= safeText($row['description']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['schedule_lat']) && !empty($row['schedule_lng'])): ?>
                                        <a href="https://www.google.com/maps?q=<?= $row['schedule_lat'] ?>,<?= $row['schedule_lng'] ?>" 
                                           target="_blank" 
                                           style="display:inline-flex; align-items:center; gap:3px; font-size:11px; color:#4285f4; text-decoration:none; font-weight:600;"
                                           onclick="event.stopPropagation();">
                                            📍 <?= number_format($row['schedule_lat'], 6) ?>, <?= number_format($row['schedule_lng'], 6) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-pill <?= $stClass ?>"><?= $stText ?></span>
                            </td>
                            <td>
                                <span style="padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;display:inline-flex;align-items:center;<?= $wStClass ?>">
                                    <?= $wStIcon . $wStText ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

</main>
</div>

<script>
function applyFilter() {
    const v = document.getElementById('filterSelect').value;
    window.location.href = '?filter=' + v;
}
// Auto-refresh stats
setTimeout(() => location.reload(), 60000);
</script>
</body>
</html>
