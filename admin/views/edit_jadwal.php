<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
enforce_session(['admin']);

// Auth admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /auth/login.php');
    exit;
}

$admName = $_SESSION['name'] ?? 'Admin';
$admNip  = $_SESSION['nip'] ?? 'ADMIN001';




    $pdo = Database::getInstance()->getConnection();
    require_once '../../admin/controllers/JadwalController.php';
    $scheduleController = new ScheduleController();
    $schedule_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($schedule_id <= 0) {
    die("ID jadwal tidak valid");
}

// ====================
// Ambil Data Jadwal
// ====================
$stmt = $pdo->prepare("
    SELECT s.*, u.name, u.nip
    FROM schedules s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = :id
");
$stmt->execute([':id' => $schedule_id]);
$sched = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sched) die("Jadwal tidak ditemukan.");

// ====================
// Ambil daftar zona
// ====================
    $stmt = $pdo->query("SELECT id, rw_code, name FROM zones ORDER BY rw_code ASC");
    $zones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = false;
$errorMsg = null;

// ====================
// PROSES UPDATE/HAPUS
// ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'save') {
        $zone_id    = (int)$_POST['zone_id'];
        $work_date  = $_POST['work_date'];
        $start_time = $_POST['start_time'];
        $end_time   = $_POST['end_time'];
        $desc       = trim($_POST['description']);

        if ($zone_id > 0 && $work_date && $start_time && $end_time) {
            $result = $scheduleController->updateSchedule($schedule_id, [
                'user_id'    => (int)$sched['user_id'],
                'zone_id'    => $zone_id,
                'work_date'  => $work_date,
                'start_time' => $start_time,
                'end_time'   => $end_time,
                'shift_type' => $_POST['shift_type'] ?? 'custom',
                'day_type'   => $sched['day_type'] ?? null,
                'description'=> $desc,
            ]);
            if (!empty($result['success'])) {
                $success = true;
            } else {
                $errorMsg = $result['errors']['schedule'] ?? $result['errors']['zone'] ?? $result['errors']['system'] ?? 'Gagal menyimpan jadwal';
            }
        } else {
            $errorMsg = "Semua data wajib diisi.";
        }

    } elseif ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM schedules WHERE id=:sid")
            ->execute([':sid' => $schedule_id]);

        header("Location: jadwal_penugasan.php?msg=deleted");
        exit;
    }
}

// Reload setelah update
$stmt = $pdo->prepare("
    SELECT s.*, u.name, u.nip
    FROM schedules s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = :id
");
$stmt->execute([':id' => $schedule_id]);
$sched = $stmt->fetch(PDO::FETCH_ASSOC);

// Helper
function safeText($txt) { return htmlspecialchars($txt ?? '', ENT_QUOTES, 'UTF-8'); }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Jadwal - Admin</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/jadwal.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        #mapContainer {
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #ddd;
            background: #f8f9fa;
        }
        #zoneMap {
            width: 100%;
            height: 350px;
            z-index: 1;
        }
        #zoneMap.pinned {
            border: 2px solid #28a745;
        }
        .pin-info {
            background: #e8f5e9;
            border: 1px solid #c8e6c9;
            padding: 10px 15px;
            border-radius: 6px;
            margin-top: 10px;
            display: none;
            justify-content: space-between;
            align-items: center;
        }
        .pin-info.visible {
            display: flex;
        }
        .coord-row {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #2e7d32;
            font-weight: 500;
        }
        .coord-value {
            font-family: monospace;
            font-size: 14px;
        }
        .gmaps-link {
            background: #4285f4;
            color: white;
            text-decoration: none;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .gmaps-link:hover { background: #3367d6; }
        .map-hint {
            font-size: 12px;
            color: #888;
            margin-top: 6px;
        }
    </style>
</head>

<body>
<div class="app">

<aside class="sidebar">
    <div class="brand">
        <div class="brand-title">Admin</div>
        <div class="brand-sub">Kelurahan Sunter Jaya</div>
    </div>

    <nav class="nav">
        <a href="dashboard.php" class="nav-item">Dashboard</a>
        <div class="nav-section">AKUN</div>
        <a href="../../auth/logout.php" class="nav-item">Logout</a>
    </nav>
</aside>

<main class="main">

<header class="header">
    <h1 class="page-title">Edit Jadwal</h1>
</header>

<div class="title-center">FORM EDIT JADWAL</div>

<?php if ($success): ?>
    <div class="alert-success">Jadwal berhasil diperbarui!</div>
<?php elseif ($errorMsg): ?>
    <div class="alert-error"><?= safeText($errorMsg) ?></div>
<?php endif; ?>

<section class="form-box">
<form method="post">

    <label>Nama Petugas</label>
    <input type="text" disabled value="<?= safeText($sched['name']) ?>">

    <label>NIP</label>
    <input type="text" disabled value="<?= safeText($sched['nip']) ?>">

    <label class="required">Pilih Lokasi Kerja di Peta</label>
    <input type="hidden" name="zone_id" id="zone_id" value="<?= safeText($sched['zone_id'] ?? '') ?>">
    <input type="hidden" name="latitude" id="latitude" value="<?= safeText($sched['latitude'] ?? '') ?>">
    <input type="hidden" name="longitude" id="longitude" value="<?= safeText($sched['longitude'] ?? '') ?>">
    <div id="mapContainer">
        <div id="zoneMap"></div>
    </div>
    <div class="pin-info" id="pinInfo">
        <div class="coord-row">
            <span>📍</span>
            <span class="coord-value" id="coordDisplay">-</span>
        </div>
        <a id="gmapsLink" class="gmaps-link" href="#" target="_blank">
            🌐 Lihat di Google Maps
        </a>
    </div>
    <div class="map-hint">👆 Klik di manapun pada peta untuk mengubah lokasi kerja petugas</div>
    
    <div style="margin-top: 15px;">
        <label for="location_name" class="required">Nama Lokasi Kerja</label>
        <input type="text" name="location_name" id="location_name" class="form-input" 
            value="<?= safeText($sched['location_name'] ?? '') ?>" 
            placeholder="Klik peta untuk memuat nama lokasi otomatis..." required style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
    </div>

    <label>Tanggal Kerja</label>
    <input type="date" name="work_date" required value="<?= safeText($sched['work_date']) ?>">

    <label>Jenis Shift</label>
    <div style="display: flex; gap: 15px; margin-bottom: 15px;">
        <label>
            <input type="radio" name="shift_type" value="shift1" 
                <?= ($sched['shift_type'] ?? '') == 'shift1' ? 'checked' : '' ?>>
            Shift Pagi (06:00 - 14:00)
        </label>
        <label>
            <input type="radio" name="shift_type" value="shift2"
                <?= ($sched['shift_type'] ?? '') == 'shift2' ? 'checked' : '' ?>>
            Shift Siang (15:00 - 22:00)
        </label>
        <label>
            <input type="radio" name="shift_type" value="custom" 
                <?= ($sched['shift_type'] ?? 'custom') == 'custom' ? 'checked' : '' ?>>
            Custom
        </label>
    </div>

    <label>Waktu Mulai</label>
    <input type="time" name="start_time" id="start_time" required value="<?= safeText(substr($sched['start_time'],0,5)) ?>">

    <label>Waktu Selesai</label>
    <input type="time" name="end_time" id="end_time" required value="<?= safeText(substr($sched['end_time'],0,5)) ?>">

    <label>Deskripsi Tugas</label>
    <textarea name="description"><?= safeText($sched['description']) ?></textarea>

    <div class="btn-row-2">
        <button class="btn-delete" type="submit" name="action" value="delete">HAPUS</button>
        <button class="btn-submit" type="submit" name="action" value="save">SIMPAN PERUBAHAN</button>
    </div>

</form>
</section>

</main>

</div>

// Leaflet JS
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const shiftOptions = document.querySelectorAll('input[name="shift_type"]');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    
    shiftOptions.forEach(option => {
        option.addEventListener('change', function() {
            if (this.value === 'shift1') {
                startTimeInput.value = '06:00';
                endTimeInput.value = '14:00';
            } else if (this.value === 'shift2') {
                startTimeInput.value = '15:00';
                endTimeInput.value = '22:00';
            }
        });
    });

    // Form validation before submit
    document.querySelector('form').addEventListener('submit', function(e) {
        if (!document.getElementById('latitude').value) {
            e.preventDefault();
            alert('Silakan klik pada peta untuk menandai lokasi kerja petugas.');
            return false;
        }
    });

    // --- LEAFLET MAP LOGIC --- //
    // Default center (DKI Jakarta / Sunter Jaya)
    let centerLat = -6.1420;
    let centerLng = 106.8780;
    let preSet = false;

    // Check if we have pre-existing coordinates
    const preLatVal = document.getElementById('latitude').value;
    const preLngVal = document.getElementById('longitude').value;
    
    if (preLatVal && preLngVal) {
        centerLat = parseFloat(preLatVal);
        centerLng = parseFloat(preLngVal);
        preSet = true;
    }

    const map = L.map('zoneMap').setView([centerLat, centerLng], preSet ? 16 : 14);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // Red pin icon for selected location
    const pinIcon = L.divIcon({
        className: 'pin-marker',
        html: '<div style="position:relative;"><div style="width:30px;height:30px;border-radius:50% 50% 50% 0;background:#ef4444;transform:rotate(-45deg);border:3px solid white;box-shadow:0 3px 10px rgba(0,0,0,0.35);"></div><div style="position:absolute;top:6px;left:6px;width:18px;height:18px;border-radius:50%;background:white;transform:rotate(-45deg);"></div></div>',
        iconSize: [36, 36],
        iconAnchor: [18, 36]
    });

    let currentPin = null;

    // Initialize map with existing pin if available
    if (preSet) {
        currentPin = L.marker([centerLat, centerLng], { icon: pinIcon }).addTo(map);
        document.getElementById('coordDisplay').textContent = centerLat.toFixed(6) + ', ' + centerLng.toFixed(6);
        document.getElementById('gmapsLink').href = 'https://www.google.com/maps?q=' + centerLat.toFixed(8) + ',' + centerLng.toFixed(8);
        document.getElementById('pinInfo').classList.add('visible');
        document.getElementById('zoneMap').classList.add('pinned');
    }

    // Click anywhere on map to place new pin
    map.on('click', function(e) {
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;

        if (currentPin) {
            map.removeLayer(currentPin);
        }

        currentPin = L.marker([lat, lng], { icon: pinIcon }).addTo(map);

        document.getElementById('latitude').value = lat.toFixed(8);
        document.getElementById('longitude').value = lng.toFixed(8);

        const coordText = lat.toFixed(6) + ', ' + lng.toFixed(6);
        document.getElementById('coordDisplay').textContent = coordText;

        const gmapsUrl = 'https://www.google.com/maps?q=' + lat.toFixed(8) + ',' + lng.toFixed(8);
        document.getElementById('gmapsLink').href = gmapsUrl;

        // Fetch location name via Reverse Geocoding
        const locInput = document.getElementById('location_name');
        locInput.value = 'Memuat alamat...';
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
            .then(res => res.json())
            .then(data => {
                let locName = data.display_name;
                if (data.address) {
                    let parts = [];
                    if (data.address.road) parts.push(data.address.road);
                    if (data.address.suburb) parts.push(data.address.suburb);
                    else if (data.address.neighbourhood) parts.push(data.address.neighbourhood);
                    if (data.address.village || data.address.city_district) parts.push(data.address.village || data.address.city_district);
                    if (parts.length > 0) locName = parts.join(', ');
                }
                locInput.value = locName || '';
            })
            .catch(() => {
                locInput.value = '';
                locInput.placeholder = 'Gagal memuat, silakan ketik manual...';
            });

        document.getElementById('pinInfo').classList.add('visible');
        document.getElementById('zoneMap').classList.add('pinned');
    });

    setTimeout(() => map.invalidateSize(), 300);
});
</script>

</body>
</html>
