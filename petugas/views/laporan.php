<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
enforce_session(['petugas']);

// ========================
// 1. Proteksi akses
// ========================
if (!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
if ($role !== 'petugas') {
    if ($role === 'admin') {
        header('Location: /admin/views/dashboard.php');
    } elseif ($role === 'supervisor') {
        header('Location: /supervisor/views/dashboard.php');
    } else {
        header('Location: /auth/login.php');
    }
    exit;
}

// ========================
// 2. Helper kecil
// ========================
if (!function_exists('safeText')) {
    function safeText($text) {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function avatarInitials($name) {
    $name = trim((string)$name);
    if ($name === '') return 'P';
    $parts = preg_split('/\s+/', $name);
    $first = $parts[0] ?? '';
    $last = $parts[count($parts) - 1] ?? '';
    $pick = $first;
    if ($last !== '' && $last !== $first) {
        $pick = $first . ' ' . $last;
    }
    $letters = preg_split('//u', $pick, -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    foreach ($letters as $ch) {
        if (preg_match('/[A-Za-z0-9]/u', $ch)) {
            $out .= $ch;
            if ((function_exists('mb_strlen') ? mb_strlen($out) : strlen($out)) >= 2) break;
        }
    }
    if ($out === '') {
        $out = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
    }
    return strtoupper($out);
}

function fmtTime($time)
{
    if (empty($time)) return '';
    return date('H.i', strtotime($time));
}

function sessionFromTime($time)
{
    if (!$time) return 'pagi';
    $h = (int)date('H', strtotime($time));
    if ($h < 11) return 'pagi';
    if ($h < 15) return 'siang';
    if ($h < 19) return 'sore';
    return 'malam';
}

// ========================
// 3. Ambil data user & jadwal hari ini
// ========================
$pdo = Database::getInstance()->getConnection();
require_once '../../petugas/controllers/PetugasController.php';
$petugasController = new PetugasController();

$userId = (int)$_SESSION['user_id'];
$pName  = $_SESSION['name'] ?? '';
$pNip   = $_SESSION['nip'] ?? '';
$pStatus = 'nonaktif';

try {
    $profileRes = $petugasController->getProfileData($userId);
    if (!empty($profileRes['success'])) {
        $u = $profileRes['user'] ?? [];
        $pName   = $u['name']  ?? $pName;
        $pNip    = $u['nip']   ?? $pNip;
        $pStatus = $u['status']?? 'nonaktif';
        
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
    } else {
        session_destroy();
        header('Location: login.php');
        exit;
    }

    $jadwalRes = $petugasController->getJadwalHariIni($userId);
    
    if (empty($jadwalRes['success'])) {
        $assignments = [];
    } else {
        $assignments = $jadwalRes['jadwal'] ?? [];
    }

} catch (Throwable $e) {
    error_log("EXCEPTION laporan.php: " . $e->getMessage());
    $assignments = [];
}

// ========================
// 4. Proses submit laporan
// ========================
$msg = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $petugasController->submitLaporan($userId, $_POST, $_FILES);
    if (!empty($result['success'])) {
        $success = true;
    } else {
        $success = false;
        $errors = $result['errors'] ?? [];
        if (is_array($errors)) {
            $msg = array_values($errors);
        } else {
            $msg = [$result['error'] ?? 'Gagal mengirim laporan'];
        }
    }
}

// ========================
// 5. Label tanggal
// ========================
$dayNames = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$dayName = $dayNames[(int)date('w')];
$dateLabel = $dayName . ', ' . date('d/m/Y');

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Laporan Penugasan | SMPP</title>
  <link rel="stylesheet" href="../css/laporan.css" />
  <link href="https://fonts.googleapis.com/css2?family=Karla:wght@400;500;700;800;900&display=swap" rel="stylesheet">
  <style>
    /* ===== CAMERA STYLES ===== */
    .camera-overlay {
      position: fixed;
      inset: 0;
      background: #000;
      z-index: 9999;
      display: none;
      flex-direction: column;
    }
    .camera-overlay.active {
      display: flex;
    }
    .camera-video-container {
      flex: 1;
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #000;
    }
    .camera-video-container video {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    /* Live overlay text on camera */
    .camera-live-info {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: rgba(0,0,0,0.55);
      color: #fff;
      padding: 10px 14px;
      font-size: 12px;
      line-height: 1.6;
      font-family: 'Karla', monospace;
      pointer-events: none;
    }
    .camera-live-info .info-line {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .camera-live-info .info-line .icon {
      font-size: 14px;
      width: 18px;
      text-align: center;
    }
    .camera-controls {
      background: #111;
      padding: 20px;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 30px;
    }
    .camera-btn-capture {
      width: 70px;
      height: 70px;
      border-radius: 50%;
      border: 4px solid #fff;
      background: transparent;
      cursor: pointer;
      position: relative;
      transition: all 0.2s;
    }
    .camera-btn-capture::after {
      content: '';
      position: absolute;
      inset: 4px;
      border-radius: 50%;
      background: #fff;
      transition: all 0.15s;
    }
    .camera-btn-capture:active::after {
      transform: scale(0.85);
    }
    .camera-btn-close, .camera-btn-switch {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      border: none;
      background: rgba(255,255,255,0.2);
      color: #fff;
      font-size: 22px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* Preview after capture */
    .camera-preview-overlay {
      position: fixed;
      inset: 0;
      background: #000;
      z-index: 10000;
      display: none;
      flex-direction: column;
    }
    .camera-preview-overlay.active {
      display: flex;
    }
    .camera-preview-overlay img {
      flex: 1;
      object-fit: contain;
      background: #000;
    }
    .camera-preview-actions {
      background: #111;
      padding: 20px;
      display: flex;
      justify-content: center;
      gap: 20px;
    }
    .preview-btn {
      padding: 12px 28px;
      border-radius: 10px;
      border: none;
      font-size: 16px;
      font-weight: 700;
      cursor: pointer;
      font-family: 'Karla', sans-serif;
    }
    .preview-btn-retake {
      background: #ef4444;
      color: #fff;
    }
    .preview-btn-confirm {
      background: #22c55e;
      color: #fff;
    }

    /* Photo preview in form */
    .photo-preview-box {
      width: 100%;
      max-width: 322px;
      border-radius: 12px;
      overflow: hidden;
      margin-bottom: 15px;
      margin-top: 10px;
      position: relative;
      display: none;
    }
    .photo-preview-box.has-photo {
      display: block;
    }
    .photo-preview-box img {
      width: 100%;
      display: block;
      border-radius: 12px;
    }
    .photo-preview-box .retake-label {
      position: absolute;
      bottom: 8px;
      right: 8px;
      background: rgba(0,0,0,0.6);
      color: #fff;
      padding: 4px 12px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }
    
    /* Upload box camera style */
    .upload-box {
      position: relative;
    }
    .upload-box .camera-icon {
      width: 44px;
      height: 44px;
      margin-bottom: 2px;
    }
    
    /* Loading spinner */
    .upload-loading {
      display: none;
      align-items: center;
      justify-content: center;
      gap: 8px;
      color: #FF9470;
      font-weight: 700;
      font-size: 14px;
      margin-bottom: 10px;
    }
    .upload-loading.active {
      display: flex;
    }
    .spinner {
      width: 20px;
      height: 20px;
      border: 3px solid rgba(255,148,112,0.3);
      border-top: 3px solid #FF9470;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }
    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* GPS status badge */
    .gps-status {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      margin-bottom: 15px;
    }
    .gps-status.loading {
      background: #fef3c7;
      color: #92400e;
    }
    .gps-status.ready {
      background: #dcfce7;
      color: #166534;
    }
    .gps-status.error {
      background: #fee2e2;
      color: #991b1b;
    }
    .gps-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      display: inline-block;
    }
    .gps-status.loading .gps-dot { background: #f59e0b; animation: pulse 1s infinite; }
    .gps-status.ready .gps-dot { background: #22c55e; }
    .gps-status.error .gps-dot { background: #ef4444; }
    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.3; }
    }
  </style>
</head>
<body>

  <!-- POPUP PERINGATAN -->
  <div id="popup-peringatan" class="popup-overlay">
    <div class="popup-box">
      <h2>PERINGATAN!</h2>
      <p>
        Untuk seluruh Petugas PPSU, jika Anda ingin membuat laporan, 
        Anda wajib <b>mengambil foto langsung dari kamera</b> 
        sebelum dan sesudah pekerjaan. Terima kasih.
      </p>
      <button id="btnPeringatan" class="popup-btn">Konfirmasi</button>
    </div>
  </div>

  <!-- POPUP SUKSES -->
  <div id="popup-sukses" class="popup-overlay" style="<?php echo $success ? 'display:flex;' : 'display:none;'; ?>">
    <div class="popup-box">
      <h2>Laporan Sukses</h2>
      <button id="btnSukses" class="popup-btn">Konfirmasi</button>
    </div>
  </div>

  <!-- CAMERA FULLSCREEN OVERLAY -->
  <div id="camera-overlay" class="camera-overlay">
    <div class="camera-video-container">
      <video id="cameraVideo" autoplay playsinline muted></video>
      <div class="camera-live-info" id="cameraLiveInfo">
        <div class="info-line"><span class="icon">📅</span> <span id="liveTimestamp">--</span></div>
        <div class="info-line"><span class="icon">📍</span> <span id="liveLocation">Memuat lokasi...</span></div>
        <div class="info-line"><span class="icon">🌐</span> <span id="liveCoords">Memuat koordinat...</span></div>
      </div>
    </div>
    <div class="camera-controls">
      <button class="camera-btn-close" id="cameraClose" title="Tutup">✕</button>
      <button class="camera-btn-capture" id="cameraCapture" title="Ambil Foto"></button>
      <button class="camera-btn-switch" id="cameraSwitch" title="Ganti Kamera">🔄</button>
    </div>
  </div>

  <!-- CAMERA PREVIEW OVERLAY -->
  <div id="camera-preview" class="camera-preview-overlay">
    <img id="previewImage" src="" alt="Preview" />
    <div class="camera-preview-actions">
      <button class="preview-btn preview-btn-retake" id="previewRetake">Foto Ulang</button>
      <button class="preview-btn preview-btn-confirm" id="previewConfirm">Gunakan Foto</button>
    </div>
  </div>

  <!-- Hidden canvas for capture -->
  <canvas id="captureCanvas" style="display:none;"></canvas>

  <!-- HALAMAN LAPORAN -->
  <div class="laporan-container">

    <!-- HEADER -->
    <header class="dash-header">
      <div class="header-top" onclick="location.href='profile.php'" role="button" tabindex="0">
        <div class="user-info">
          <h3 class="user-name"><?php echo safeText($pName); ?></h3>
          <p class="user-nip"><?php echo safeText($pNip); ?></p>
        </div>
        <div class="avatar-icon">
          <img src="<?php echo safeText($photoPath); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover; border-radius: 50%;">
        </div>
      </div>
    </header>

    <section class="judul">
      <div class="judul-content">
        <h2 class="form-title">LAPORAN PENUGASAN</h2>
      </div>
    </section>
    
    <!-- ISI LAPORAN -->
    <section class="laporan-form">

      <?php
        $canSubmitReport = in_array($pStatus, ['online', 'offline']);
        
        if (!$canSubmitReport) {
            $statusMsg = ($pStatus === 'cuti') 
                ? 'sedang <b>cuti</b>. Laporan tidak dapat dikirim selama cuti.'
                : '<b>nonaktif</b>. Hubungi Admin untuk mengaktifkan akun Anda.';
            echo '<div style="color:#b00020;margin-bottom:10px;font-size:14px;">Status Anda saat ini ' . $statusMsg . '</div>';
        } elseif (empty($assignments)) {
            echo '<div style="color:#b00020;margin-bottom:10px;font-size:14px;">Tidak ada jadwal aktif untuk hari ini.</div>';
        }
      ?>

      <!-- GPS Status Badge -->
      <div class="gps-status loading" id="gpsStatus">
        <span class="gps-dot"></span>
        <span id="gpsStatusText">Mendapatkan lokasi GPS...</span>
      </div>

      <form id="laporanForm" method="post" action="">
        <!-- Lokasi sekaligus memilih jadwal -->
        <label>Lokasi :</label>
        <select id="lokasi" name="schedule_id" <?php echo (empty($assignments) || !$canSubmitReport) ? 'disabled' : ''; ?>>
          <option value="">Pilih Lokasi Kerja</option>
          <?php foreach ($assignments as $a): ?>
            <?php
              $lblTime = fmtTime($a['start_time']) . ' - ' . fmtTime($a['end_time']);
              $desc = $a['description'] ?? '-';
              $isSelected = (isset($_GET['schedule_id']) && $_GET['schedule_id'] == $a['id']) ? 'selected' : '';
            ?>
            <option 
              value="<?php echo (int)$a['id']; ?>"
              data-waktu="<?php echo safeText($lblTime); ?>"
              data-deskripsi="<?php echo safeText($desc); ?>"
              <?php echo $isSelected; ?>
            >
              <?php echo safeText($a['zone_name'] . " ($desc)"); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <!-- Waktu hanya display -->
        <label>Waktu :</label>
        <select id="waktu" name="waktu_display" disabled>
          <option>Pilih Waktu Kerja</option>
        </select>
        
        <!-- Deskripsi Pekerjaan Display -->
        <label>Deskripsi Pekerjaan :</label>
        <input type="text" id="deskripsi_display" class="input-readonly" placeholder="Deskripsi tugas..." readonly disabled 
               style="width:100%; padding:12px; margin-bottom:15px; border:1px solid #ddd; border-radius:8px; background:#f9f9f9; color:#555;">

        <!-- FOTO SEBELUM -->
        <label>Sebelum Pekerjaan :</label>
        <div class="upload-box" id="upload-before" <?php echo (!$canSubmitReport) ? '' : 'onclick="openCamera(\'before\')"'; ?>>
          <svg class="camera-icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
            <circle cx="12" cy="13" r="4"/>
          </svg>
          <p>Tekan Untuk Buka Kamera</p>
        </div>
        <div class="photo-preview-box" id="preview-before">
          <img id="preview-before-img" src="" alt="Foto Sebelum" />
          <span class="retake-label" onclick="openCamera('before')">📷 Foto Ulang</span>
        </div>
        <div class="upload-loading" id="loading-before">
          <div class="spinner"></div>
          <span>Menyimpan foto...</span>
        </div>

        <!-- FOTO SESUDAH -->
        <label>Setelah Pekerjaan :</label>
        <div class="upload-box" id="upload-after" <?php echo (!$canSubmitReport) ? '' : 'onclick="openCamera(\'after\')"'; ?>>
          <svg class="camera-icon" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
            <circle cx="12" cy="13" r="4"/>
          </svg>
          <p>Tekan Untuk Buka Kamera</p>
        </div>
        <div class="photo-preview-box" id="preview-after">
          <img id="preview-after-img" src="" alt="Foto Sesudah" />
          <span class="retake-label" onclick="openCamera('after')">📷 Foto Ulang</span>
        </div>
        <div class="upload-loading" id="loading-after">
          <div class="spinner"></div>
          <span>Menyimpan foto...</span>
        </div>

        <!-- Hidden inputs for camera photo data -->
        <input type="hidden" id="camera_before_path" name="camera_before_path" />
        <input type="hidden" id="camera_after_path" name="camera_after_path" />
        <input type="hidden" id="camera_before_lat" name="camera_before_lat" />
        <input type="hidden" id="camera_before_lng" name="camera_before_lng" />
        <input type="hidden" id="camera_after_lat" name="camera_after_lat" />
        <input type="hidden" id="camera_after_lng" name="camera_after_lng" />
        <input type="hidden" id="camera_before_location" name="camera_before_location" />
        <input type="hidden" id="camera_after_location" name="camera_after_location" />
        <input type="hidden" id="camera_before_timestamp" name="camera_before_timestamp" />
        <input type="hidden" id="camera_after_timestamp" name="camera_after_timestamp" />

        <button type="submit" class="btn-kirim" id="btnKirim"
                <?php echo (empty($assignments) || !$canSubmitReport) ? 'disabled' : ''; ?>>
          Kirim Laporan
        </button>
      </form>
    </section>

    <!-- FOOTER -->
    <footer class="footer-btns">
      <div class="footer-wrapper">
        <button class="circle-btn start-btn" onclick="location.href='dashboard.php'">
          <img src="../../assets/icon/icon-home.png" alt="Dashboard" class="btn-icon">
        </button>
        
        <button class="circle-btn map-btn" onclick="location.href='riwayat.php'">
          <img src="../../assets/icon/icon-riwayat.png" alt="Riwayat" class="btn-icon">
        </button>
      </div>
    </footer>

  </div>

  <script>
    // ============================
    // GPS / Location State
    // ============================
    let currentLatitude = null;
    let currentLongitude = null;
    let currentLocationText = 'Memuat lokasi...';
    let gpsReady = false;
    let locationWatchId = null;

    // ============================
    // Camera State
    // ============================
    let currentStream = null;
    let currentCameraType = 'before'; // 'before' or 'after'
    let facingMode = 'environment'; // rear camera by default
    let liveTimestampInterval = null;

    // ============================
    // Local Storage Draft
    // ============================
    const STORAGE_KEY = 'laporan_draft_<?php echo $userId; ?>';

    function saveDraft() {
      const draft = {
        schedule_id: document.getElementById('lokasi') ? document.getElementById('lokasi').value : '',
        camera_before_path: document.getElementById('camera_before_path').value,
        camera_after_path: document.getElementById('camera_after_path').value,
        camera_before_lat: document.getElementById('camera_before_lat').value,
        camera_before_lng: document.getElementById('camera_before_lng').value,
        camera_after_lat: document.getElementById('camera_after_lat').value,
        camera_after_lng: document.getElementById('camera_after_lng').value,
        camera_before_location: document.getElementById('camera_before_location').value,
        camera_after_location: document.getElementById('camera_after_location').value,
        camera_before_timestamp: document.getElementById('camera_before_timestamp').value,
        camera_after_timestamp: document.getElementById('camera_after_timestamp').value
      };
      localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
    }

    function loadDraft() {
      const draftStr = localStorage.getItem(STORAGE_KEY);
      if (draftStr) {
        try {
          const draft = JSON.parse(draftStr);
          
          if (draft.schedule_id) {
            const lok = document.getElementById('lokasi');
            if (lok && !lok.disabled) {
                const urlParams = new URLSearchParams(window.location.search);
                if (!urlParams.get('schedule_id')) {
                    lok.value = draft.schedule_id;
                }
            }
          }
          
          if (draft.camera_before_path) {
            document.getElementById('camera_before_path').value = draft.camera_before_path;
            document.getElementById('camera_before_lat').value = draft.camera_before_lat || '';
            document.getElementById('camera_before_lng').value = draft.camera_before_lng || '';
            document.getElementById('camera_before_location').value = draft.camera_before_location || '';
            document.getElementById('camera_before_timestamp').value = draft.camera_before_timestamp || '';
            document.getElementById('preview-before-img').src = '../../public/uploads/' + draft.camera_before_path;
            document.getElementById('preview-before').classList.add('has-photo');
            document.getElementById('upload-before').style.display = 'none';
          }
          
          if (draft.camera_after_path) {
            document.getElementById('camera_after_path').value = draft.camera_after_path;
            document.getElementById('camera_after_lat').value = draft.camera_after_lat || '';
            document.getElementById('camera_after_lng').value = draft.camera_after_lng || '';
            document.getElementById('camera_after_location').value = draft.camera_after_location || '';
            document.getElementById('camera_after_timestamp').value = draft.camera_after_timestamp || '';
            document.getElementById('preview-after-img').src = '../../public/uploads/' + draft.camera_after_path;
            document.getElementById('preview-after').classList.add('has-photo');
            document.getElementById('upload-after').style.display = 'none';
          }
        } catch (e) {
          console.error('Error loading draft', e);
        }
      }
    }

    function clearDraft() {
      localStorage.removeItem(STORAGE_KEY);
    }

    // ============================
    // DOM Elements
    // ============================
    const cameraOverlay = document.getElementById('camera-overlay');
    const cameraVideo = document.getElementById('cameraVideo');
    const cameraCapture = document.getElementById('cameraCapture');
    const cameraClose = document.getElementById('cameraClose');
    const cameraSwitch = document.getElementById('cameraSwitch');
    const cameraPreview = document.getElementById('camera-preview');
    const previewImage = document.getElementById('previewImage');
    const previewRetake = document.getElementById('previewRetake');
    const previewConfirm = document.getElementById('previewConfirm');
    const captureCanvas = document.getElementById('captureCanvas');

    // ============================
    // 1. Initialize GPS
    // ============================
    function initGPS() {
      const statusEl = document.getElementById('gpsStatus');
      const statusText = document.getElementById('gpsStatusText');

      if (!navigator.geolocation) {
        statusEl.className = 'gps-status error';
        statusText.textContent = 'GPS tidak didukung di browser ini';
        return;
      }

      locationWatchId = navigator.geolocation.watchPosition(
        async (position) => {
          currentLatitude = position.coords.latitude;
          currentLongitude = position.coords.longitude;
          gpsReady = true;

          statusEl.className = 'gps-status ready';
          statusText.textContent = `GPS aktif (${currentLatitude.toFixed(6)}, ${currentLongitude.toFixed(6)})`;

          // Reverse geocode (Nominatim - free, no API key)
          try {
            const resp = await fetch(
              `https://nominatim.openstreetmap.org/reverse?format=json&lat=${currentLatitude}&lon=${currentLongitude}&zoom=18&addressdetails=1`,
              { headers: { 'Accept-Language': 'id' } }
            );
            const data = await resp.json();
            if (data && data.display_name) {
              // Shorten the display name
              const parts = data.display_name.split(',');
              currentLocationText = parts.slice(0, 3).join(',').trim();
            }
          } catch (e) {
            console.warn('Reverse geocode failed:', e);
            currentLocationText = 'Lokasi tersedia (geocoding gagal)';
          }
        },
        (error) => {
          console.error('GPS Error:', error);
          statusEl.className = 'gps-status error';
          switch (error.code) {
            case error.PERMISSION_DENIED:
              statusText.textContent = 'Izin GPS ditolak. Aktifkan GPS di pengaturan.';
              break;
            case error.POSITION_UNAVAILABLE:
              statusText.textContent = 'Lokasi tidak tersedia';
              break;
            case error.TIMEOUT:
              statusText.textContent = 'Timeout mendapatkan lokasi';
              break;
            default:
              statusText.textContent = 'Error mendapatkan lokasi';
          }
        },
        {
          enableHighAccuracy: true,
          timeout: 10000,
          maximumAge: 5000
        }
      );
    }

    // ============================
    // 2. Camera Functions
    // ============================
    async function openCamera(type) {
      currentCameraType = type;
      
      try {
        // Request camera
        const constraints = {
          video: {
            facingMode: facingMode,
            width: { ideal: 1280 },
            height: { ideal: 960 }
          },
          audio: false
        };

        currentStream = await navigator.mediaDevices.getUserMedia(constraints);
        cameraVideo.srcObject = currentStream;
        
        // Show camera overlay
        cameraOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';

        // Start live timestamp update
        updateLiveInfo();
        liveTimestampInterval = setInterval(updateLiveInfo, 1000);

      } catch (err) {
        console.error('Camera Error:', err);
        if (err.name === 'NotAllowedError') {
          alert('Izin kamera ditolak. Harap izinkan akses kamera di pengaturan browser.');
        } else if (err.name === 'NotFoundError') {
          alert('Kamera tidak ditemukan pada perangkat ini.');
        } else {
          alert('Gagal membuka kamera: ' + err.message);
        }
      }
    }

    function stopCamera() {
      if (currentStream) {
        currentStream.getTracks().forEach(track => track.stop());
        currentStream = null;
      }
      cameraVideo.srcObject = null;
      cameraOverlay.classList.remove('active');
      document.body.style.overflow = '';
      
      if (liveTimestampInterval) {
        clearInterval(liveTimestampInterval);
        liveTimestampInterval = null;
      }
    }

    function updateLiveInfo() {
      const now = new Date();
      const dateStr = now.toLocaleDateString('id-ID', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
      });
      const timeStr = now.toLocaleTimeString('id-ID', { hour12: false });

      document.getElementById('liveTimestamp').textContent = `${dateStr}, ${timeStr} WIB`;
      document.getElementById('liveLocation').textContent = currentLocationText || 'Memuat lokasi...';
      document.getElementById('liveCoords').textContent = (currentLatitude && currentLongitude)
        ? `${currentLatitude.toFixed(6)}, ${currentLongitude.toFixed(6)}`
        : 'Memuat koordinat...';
    }

    function capturePhoto() {
      const video = cameraVideo;
      const canvas = captureCanvas;
      
      // Set canvas to video dimensions
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      
      const ctx = canvas.getContext('2d');
      
      // Draw video frame
      ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
      
      // Draw overlay on canvas
      drawOverlay(ctx, canvas.width, canvas.height);
      
      // Get image as data URL
      const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
      
      // Show preview
      previewImage.src = dataUrl;
      cameraPreview.classList.add('active');
    }

    function drawOverlay(ctx, width, height) {
      const now = new Date();
      const dateStr = now.toLocaleDateString('id-ID', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
      });
      const timeStr = now.toLocaleTimeString('id-ID', { hour12: false });

      // Semi-transparent bar at bottom
      const barHeight = Math.max(80, height * 0.1);
      const barY = height - barHeight;
      
      ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
      ctx.fillRect(0, barY, width, barHeight);
      
      // Text settings
      const fontSize = Math.max(14, Math.min(20, width * 0.025));
      ctx.font = `bold ${fontSize}px Karla, Arial, sans-serif`;
      ctx.textBaseline = 'top';
      
      const lineHeight = fontSize * 1.5;
      const padding = 12;
      let y = barY + padding;
      
      // Line 1: Timestamp
      const timestampLine = `📅 ${dateStr}, ${timeStr} WIB`;
      ctx.fillStyle = 'rgba(0,0,0,0.5)';
      ctx.fillText(timestampLine, padding + 1, y + 1);
      ctx.fillStyle = '#fff';
      ctx.fillText(timestampLine, padding, y);
      y += lineHeight;
      
      // Line 2: Location
      const locationLine = '📍 ' + (currentLocationText || 'Lokasi tidak tersedia');
      const maxLocLen = Math.floor(width / (fontSize * 0.55));
      const truncatedLoc = locationLine.length > maxLocLen 
        ? locationLine.substring(0, maxLocLen - 3) + '...' 
        : locationLine;
      ctx.fillStyle = 'rgba(0,0,0,0.5)';
      ctx.fillText(truncatedLoc, padding + 1, y + 1);
      ctx.fillStyle = '#fff';
      ctx.fillText(truncatedLoc, padding, y);
      y += lineHeight;
      
      // Line 3: Coordinates
      const coordsLine = '🌐 GPS: ' + (
        (currentLatitude && currentLongitude)
          ? `${currentLatitude.toFixed(6)}, ${currentLongitude.toFixed(6)}`
          : 'Tidak tersedia'
      );
      ctx.fillStyle = 'rgba(0,0,0,0.5)';
      ctx.fillText(coordsLine, padding + 1, y + 1);
      ctx.fillStyle = '#fff';
      ctx.fillText(coordsLine, padding, y);
    }

    // ============================
    // 3. Upload captured photo to server
    // ============================
    async function uploadCameraPhoto(type, dataUrl) {
      const loadingEl = document.getElementById('loading-' + type);
      loadingEl.classList.add('active');

      try {
        const base64Data = dataUrl.split(',')[1];
        const now = new Date();
        const timestamp = now.getFullYear() + '-' + 
          String(now.getMonth()+1).padStart(2,'0') + '-' + 
          String(now.getDate()).padStart(2,'0') + ' ' + 
          String(now.getHours()).padStart(2,'0') + ':' + 
          String(now.getMinutes()).padStart(2,'0') + ':' + 
          String(now.getSeconds()).padStart(2,'0');

        const response = await fetch('../../api/upload/camera_photo.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            photo: base64Data,
            type: type,
            latitude: currentLatitude,
            longitude: currentLongitude,
            location_text: currentLocationText,
            timestamp: timestamp
          })
        });

        const result = await response.json();
        
        if (result.success) {
          // Set hidden form fields
          document.getElementById('camera_' + type + '_path').value = result.path;
          document.getElementById('camera_' + type + '_lat').value = currentLatitude || '';
          document.getElementById('camera_' + type + '_lng').value = currentLongitude || '';
          document.getElementById('camera_' + type + '_location').value = currentLocationText || '';
          document.getElementById('camera_' + type + '_timestamp').value = timestamp;

          // Show preview in form
          const previewBox = document.getElementById('preview-' + type);
          const previewImg = document.getElementById('preview-' + type + '-img');
          const uploadBox = document.getElementById('upload-' + type);
          
          previewImg.src = dataUrl;
          previewBox.classList.add('has-photo');
          uploadBox.style.display = 'none';
          
          loadingEl.classList.remove('active');
          
          // Save draft automatically
          saveDraft();
          
          return true;
        } else {
          throw new Error(result.error || 'Upload failed');
        }
      } catch (err) {
        console.error('Upload error:', err);
        loadingEl.classList.remove('active');
        alert('Gagal menyimpan foto: ' + err.message);
        return false;
      }
    }

    // ============================
    // 4. Event Listeners
    // ============================
    
    // Capture button
    cameraCapture.addEventListener('click', () => capturePhoto());

    // Close camera
    cameraClose.addEventListener('click', () => stopCamera());

    // Switch camera
    cameraSwitch.addEventListener('click', async () => {
      facingMode = (facingMode === 'environment') ? 'user' : 'environment';
      stopCamera();
      await openCamera(currentCameraType);
    });

    // Preview: Retake
    previewRetake.addEventListener('click', () => {
      cameraPreview.classList.remove('active');
      // Camera is still running
    });

    // Preview: Confirm
    previewConfirm.addEventListener('click', async () => {
      const dataUrl = previewImage.src;
      cameraPreview.classList.remove('active');
      stopCamera();
      
      // Upload to server
      await uploadCameraPhoto(currentCameraType, dataUrl);
    });

    // ============================
    // 5. Popup handlers
    // ============================
    const popupPeringatan = document.getElementById('popup-peringatan');
    const btnPeringatan   = document.getElementById('btnPeringatan');
    const popupSukses     = document.getElementById('popup-sukses');
    const btnSukses       = document.getElementById('btnSukses');

    if (btnPeringatan) {
      btnPeringatan.addEventListener('click', function() {
        popupPeringatan.style.display = 'none';
      });
    }
    if (btnSukses) {
      btnSukses.addEventListener('click', function() {
        popupSukses.style.display = 'none';
        window.location.href = 'dashboard.php';
      });
    }

    // ============================
    // 6. Form validation before submit
    // ============================
    document.getElementById('laporanForm').addEventListener('submit', function(e) {
      const beforePath = document.getElementById('camera_before_path').value;
      const afterPath = document.getElementById('camera_after_path').value;
      
      if (!beforePath) {
        e.preventDefault();
        alert('Silakan ambil foto SEBELUM pekerjaan dari kamera terlebih dahulu.');
        return;
      }
      if (!afterPath) {
        e.preventDefault();
        alert('Silakan ambil foto SESUDAH pekerjaan dari kamera terlebih dahulu.');
        return;
      }
    });

    // ============================
    // 7. Lokasi & Waktu sync
    // ============================
    const selectLokasi = document.getElementById('lokasi');
    const selectWaktu  = document.getElementById('waktu');
    const inputDeskripsi = document.getElementById('deskripsi_display');

    if (selectLokasi && selectWaktu) {
      if(selectLokasi.value) {
          setTimeout(() => selectLokasi.dispatchEvent(new Event('change')), 100);
      }
      
      selectLokasi.addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        const waktu = opt.getAttribute('data-waktu') || 'Pilih Waktu Kerja';
        const desc  = opt.getAttribute('data-deskripsi') || '';

        selectWaktu.innerHTML = '';
        const o = document.createElement('option');
        o.textContent = waktu;
        selectWaktu.appendChild(o);
        
        if(inputDeskripsi) {
            inputDeskripsi.value = desc;
        }
        
        saveDraft(); // save selection to draft
      });
    }

    // ============================
    // 8. Error popup
    // ============================
    <?php if (!empty($msg)): ?>
    const popupError = document.getElementById('popup-peringatan');
    if (popupError) {
        const pContent = popupError.querySelector('p');
        if (pContent) {
            pContent.innerHTML = '<ul style="text-align:left; margin:0; padding-left:20px; line-height:1.6;">' + 
                <?php foreach ($msg as $m): ?>
                    '<li><?php echo safeText($m); ?></li>' +
                <?php endforeach; ?>
            '</ul>';
        }
        popupError.querySelector('h2').innerText = "DATA BELUM LENGKAP";
        popupError.style.display = 'flex';
    }
    <?php endif; ?>

    // ============================
    // 9. Initialize
    // ============================
    document.addEventListener('DOMContentLoaded', function() {
      initGPS();
      
      <?php if ($success): ?>
      clearDraft();
      <?php else: ?>
      // Load draft if any, after a small delay to let options render
      setTimeout(() => {
        loadDraft();
        const lok = document.getElementById('lokasi');
        if (lok && lok.value) {
           lok.dispatchEvent(new Event('change'));
        }
      }, 100);
      <?php endif; ?>
    });
  </script>

  <script src="../js/live-tracking.js"></script>
</body>
</html>
