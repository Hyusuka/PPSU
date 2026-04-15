<?php
session_start();
require_once '../../config/database.php';

// Proteksi akses
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'petugas') {
    header('Location: /auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$pName  = $_SESSION['name'] ?? '';
$pNip   = $_SESSION['nip'] ?? '';

require_once '../controllers/PetugasController.php';
$controller = new PetugasController();

// Data profil
try {
    $profileRes = $controller->getProfileData($userId);
    if (!empty($profileRes['success'])) {
        $u = $profileRes['user'] ?? [];
        $pName   = $u['name']  ?? $pName;
        $pNip    = $u['nip']   ?? $pNip;
        $photoPath = $u['photo_path'] ?? '';
        
        if (!empty($photoPath) && strpos($photoPath, 'icon-avatar.png') === false) {
            if (file_exists('../../public/uploads/' . $photoPath)) {
                $photoPath = '../../public/uploads/' . $photoPath;
            } else {
                $photoPath = '../../assets/icon/icon-avatar.png';
            }
        } else {
            $photoPath = '../../assets/icon/icon-avatar.png';
        }
    }
} catch (Throwable $e) {
    $photoPath = '../../assets/icon/icon-avatar.png';
}

// Ambil seluruh jadwal aktif
try {
    $res = $controller->getSemuaJadwalAktif($userId);
    $jadwal_list = (!empty($res['success'])) ? $res['jadwal'] : [];
} catch (Throwable $e) {
    $jadwal_list = [];
}

function safeText($t) { return htmlspecialchars($t ?? '', ENT_QUOTES, 'UTF-8'); }

// Fungsi nama hari indonesia
function hariIndo($dateStr) {
    $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    return $hari[(int)date('w', strtotime($dateStr))];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jadwal Penugasan | SMPP</title>
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/riwayat.css"> <!-- Pakai style riwayat untuk cardnya -->
  <link href="https://fonts.googleapis.com/css2?family=Karla:wght@400;500;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="riwayat-container">

    <!-- HEADER PROFILE -->
    <header class="dash-header">
      <div class="header-top" onclick="location.href='profile.php'" role="button" tabindex="0">
        <div class="user-info">
          <h3 class="user-name"><?php echo safeText($pName); ?></h3>
          <p class="user-nip"><?php echo safeText($pNip); ?></p>
        </div>
        <div class="avatar-icon">
          <img src="<?php echo safeText($photoPath); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
        </div>
      </div>
    </header>

    <!-- JUDUL -->
    <section class="judul">
      <div class="judul-content" style="text-align:center;">
        <h2 class="form-title" style="margin:20px 0;">SEMUA JADWAL PENUGASAN</h2>
        <p style="color:#666; font-size:14px; margin-bottom:20px;">Daftar jadwal tugas Anda yang baru dan yang akan datang.</p>
      </div>
    </section>

    <!-- KONTEN JADWAL -->
    <section style="padding: 0 20px; margin-bottom: 120px;">
        <?php if (empty($jadwal_list)): ?>
            <div style="text-align:center; padding:40px 10px; background:var(--orange-soft); border-radius:12px;">
                <i class="fas fa-calendar-check" style="font-size:40px; color:var(--orange-main); margin-bottom:15px;"></i>
                <p style="color:var(--text-dark); font-weight:700;">Belum ada jadwal penugasan baru untuk Anda.</p>
            </div>
        <?php else: ?>
            <div class="jadwal-list-page" style="display:flex; flex-direction:column; gap:14px;">
                <?php foreach ($jadwal_list as $j): 
                    $tglIndo = date('d/m/Y', strtotime($j['work_date']));
                    $hari = hariIndo($j['work_date']);
                    
                    $wSt = $j['work_status'] ?? 'belum_mulai';
                    $statusColor = '#94a3b8'; $statusText = 'Belum Mulai'; $statusIcon = 'fa-clock';
                    $statusBg = 'rgba(148,163,184,0.15)';
                    
                    if ($wSt === 'otw') {
                        $statusColor = '#f59e0b'; $statusText = 'OTW Ke Tujuan'; $statusIcon = 'fa-car';
                        $statusBg = 'rgba(245,158,11,0.15)';
                    } elseif ($wSt === 'sedang_mengerjakan') {
                        $statusColor = '#22c55e'; $statusText = 'Sedang Mengerjakan'; $statusIcon = 'fa-tools';
                        $statusBg = 'rgba(34,197,94,0.15)';
                    } elseif ($wSt === 'sudah_melapor') {
                        $statusColor = '#0ea5e9'; $statusText = 'Sudah Melapor'; $statusIcon = 'fa-file-signature';
                        $statusBg = 'rgba(14,165,233,0.15)';
                    } elseif ($wSt === 'selesai') {
                        $statusColor = '#3b82f6'; $statusText = 'Selesai Mengerjakan'; $statusIcon = 'fa-check';
                        $statusBg = 'rgba(59,130,246,0.15)';
                    }
                    
                    $isToday = ($j['work_date'] == date('Y-m-d'));
                ?>
                    <div style="background:var(--orange-main); border-radius:14px; padding:16px; color:#fff; box-shadow:0 4px 15px rgba(255,148,112,0.3); transition:transform 0.2s;" 
                         onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                        
                        <!-- Header: Lokasi + Tanggal -->
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">
                            <div>
                                <h4 style="margin:0; font-size:15px; font-weight:800;"><?= safeText($j['zone_name']) ?></h4>
                                <div style="display:inline-block; font-size:11px; background:rgba(255,255,255,0.2); color:#fff; padding:3px 8px; border-radius:10px; font-weight:600; margin-top:5px;">
                                    RW <?= safeText($j['rw_code']) ?>
                                </div>
                            </div>
                            <div style="text-align:right; font-size:12px; color:rgba(255,255,255,0.85);">
                                <div style="font-weight:700; color:#fff;"><?= $hari ?></div>
                                <?= $tglIndo ?>
                            </div>
                        </div>
                        
                        <!-- Waktu Shift -->
                        <div style="background:rgba(255,255,255,0.15); padding:8px 12px; border-radius:8px; margin-bottom:10px; display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600;">
                            <i class="fas fa-clock"></i>
                            <?= safeText($j['start_time']) ?> - <?= safeText($j['end_time']) ?>
                        </div>

                        <!-- Deskripsi Tugas -->
                        <?php if (!empty($j['description'])): ?>
                            <?php if (($j['shift_type'] ?? '') === 'dadakan'): ?>
                            <div style="font-size:13px; margin-bottom:12px; line-height:1.5; background:rgba(255,255,255,0.15); padding:10px; border-radius:8px;">
                                <div style="font-weight:800; color:#fff; display:inline-flex; align-items:center; gap:6px; margin-bottom:4px;">
                                    <i class="fas fa-bullhorn"></i> Supervisor: <?= safeText($j['creator_name'] ?? 'Supervisor') ?>
                                </div>
                                <div style="opacity:0.9;"><strong>Tugas:</strong> <?= safeText(str_replace('[DADAKAN] ', '', $j['description'])) ?></div>
                            </div>
                            <?php else: ?>
                            <div style="font-size:12px; opacity:0.9; margin-bottom:10px; line-height:1.5;">
                                <strong>Tugas:</strong> <?= safeText($j['description']) ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <!-- Foto Tugas (Jadwal Dadakan Supervisor) -->
                        <?php if (!empty($j['task_photo'])): ?>
                        <div style="margin-bottom:12px; border-radius:8px; overflow:hidden; border:2px solid rgba(255,255,255,0.2);">
                            <img src="../../public/uploads/<?= safeText($j['task_photo']) ?>" alt="Foto Tugas" style="width:100%; height:140px; object-fit:cover; display:block;">
                            <div style="background:rgba(0,0,0,0.5); padding:6px; text-align:center; font-size:11px; font-weight:600;">Foto Lampiran Bukti/Tugas</div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Peta Lokasi -->
                        <?php if (!empty($j['schedule_lat']) && !empty($j['schedule_lng'])): ?>
                        <div style="margin-bottom:10px;">
                            <a href="https://www.google.com/maps?q=<?= $j['schedule_lat'] ?>,<?= $j['schedule_lng'] ?>" 
                               target="_blank" 
                               style="display:inline-flex; align-items:center; gap:6px; font-size:11px; color:#fff; text-decoration:none; font-weight:600; padding:5px 10px; background:rgba(255,255,255,0.2); border-radius:6px;">
                                <i class="fas fa-map-marker-alt"></i> Buka Peta Lokasi
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Footer: Status + Aksi -->
                        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid rgba(255,255,255,0.2); padding-top:10px; margin-top:4px;">
                            <div style="font-size:12px; font-weight:700; color:#fff; display:inline-flex; align-items:center; gap:6px; padding:4px 10px; background:<?= $statusBg ?>; border-radius:6px; border:1px solid <?= $statusColor ?>;">
                                <i class="fas <?= $statusIcon ?>" style="color:<?= $statusColor ?>;"></i> <?= $statusText ?>
                            </div>
                            <?php if ($isToday && $wSt === 'sedang_mengerjakan'): ?>
                                <a href="laporan.php?schedule_id=<?= $j['id'] ?>" style="background:#333; color:#fff; font-size:12px; font-weight:700; padding:6px 14px; border-radius:8px; text-decoration:none;">
                                    <i class="fas fa-camera"></i> Buat Laporan
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- FOOTER NAV -->
    <footer class="footer-btns">
      <div class="footer-wrapper">
        <button class="circle-btn start-btn" onclick="location.href='dashboard.php'">
          <img src="../../assets/icon/icon-home.png" alt="Dashboard" class="btn-icon">
        </button>
        <button class="circle-btn map-btn" onclick="location.href='riwayat.php'" title="Riwayat Laporan">
          <img src="../../assets/icon/icon-riwayat.png" alt="Riwayat" class="btn-icon">
        </button>
      </div>
    </footer>

</div>

<script src="../js/live-tracking.js"></script>
</body>
</html>
