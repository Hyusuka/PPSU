<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
enforce_session(['supervisor']);

$pdo = Database::getInstance()->getConnection();
$supId = $_SESSION['user_id'];
$supName = $_SESSION['name'] ?? 'Supervisor';
$supNip = $_SESSION['nip'] ?? 'SPV001';

// Fetch Petugas only from this supervisor's group
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.nip, u.status 
    FROM users u 
    INNER JOIN `groups` g ON u.group_id = g.id 
    WHERE g.supervisor_id = :sid AND u.role = 'petugas'
    ORDER BY u.name ASC
");
$stmt->execute([':sid' => $supId]);
$petugasList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if group exists
$stmtGrp = $pdo->prepare("SELECT id FROM `groups` WHERE supervisor_id = :sid LIMIT 1");
$stmtGrp->execute([':sid' => $supId]);
$hasGroup = $stmtGrp->fetchColumn();

// Errors & Success
$errorMsg = $_GET['error'] ?? null;
$successMsg = (isset($_GET['success']) && $_GET['success'] == '1');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Dadakan - Supervisor</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        .form-box { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-top:20px; }
        .form-title { font-weight: 800; font-size: 20px; margin-bottom: 20px; color: #21a45c; display: flex; align-items: center; gap: 10px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; }
        .form-group label.required::after { content: " *"; color: #ef4444; }
        .form-input, .form-select, .form-textarea { width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; box-sizing: border-box; transition: all 0.3s; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: #21a45c; box-shadow: 0 0 0 3px rgba(33,164,92,0.1); }
        
        /* Lokasi Toggle */
        .loc-options { display: flex; gap: 10px; margin-bottom: 15px; }
        .loc-option { flex: 1; text-align: center; padding: 12px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 8px; cursor: pointer; font-weight: 600; color: #64748b; transition: all 0.2s; }
        .loc-option input { display: none; }
        .loc-option.active { background: #eaffef; border-color: #2ab667; color: #159449; }
        
        #mapContainer { height: 300px; border-radius: 8px; border: 2px solid #e2e8f0; margin-bottom: 10px; display: none; }
        #gpsContainer { padding: 20px; background: #f0fdf4; border: 1px dashed #2ab667; border-radius: 8px; text-align: center; margin-bottom: 10px; display: none; }
        
        .btn-submit { width: 100%; background: #2ab667; color: #fff; border: none; padding: 14px; font-size: 16px; font-weight: 800; border-radius: 8px; cursor: pointer; transition: all 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #21a45c; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(33,164,92,0.2); }
        .btn-submit:disabled { background: #94a3b8; cursor: not-allowed; transform: none; box-shadow: none; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: #fef2f2; color: #b91c1c; border-left: 4px solid #ef4444; }
        .alert-success { background: #f0fdf4; color: #15803d; border-left: 4px solid #22c55e; }
        .alert-warning { background: #fffbeb; color: #b45309; border-left: 4px solid #f59e0b; }
        
        /* File Input Customization */
        .file-upload-wrapper { position: relative; width: 100%; height: 150px; border: 2px dashed #2ab667; border-radius: 12px; background: #fdfdfd; display: flex; align-items: center; justify-content: center; flex-direction: column; cursor: pointer; overflow: hidden; }
        .file-upload-wrapper input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 10; }
        .file-upload-icon { font-size: 40px; color: #2ab667; margin-bottom: 10px; }
        .file-upload-text { color: #64748b; font-weight: 600; }
        .file-preview { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 5; display: none; }
        
        .btn-gps { background: #3b82f6; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 10px; display: inline-flex; align-items: center; gap: 8px; }
        .btn-gps:hover { background: #2563eb; }
        
        .loading-spinner { display: inline-block; width: 20px; height: 20px; border: 3px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: #fff; animation: spin 1s ease-in-out infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>

<body>
<div class="layout">

    <?php $activePage = 'buat_jadwal'; ?>
    <?php require_once '../../supervisor/components/sidebar.php'; ?>
    
    <main class="content">

        <header class="header">
            <div>
                <h1 style="margin:0; font-size:24px; color:#2c3e50;">Buat Jadwal Dadakan</h1>
                <p style="margin:5px 0 0 0; color:#7f8c8d; font-size:14px;">Tugaskan pekerjaan tak terduga ke petugas Anda segera.</p>
            </div>

            <div class="profile-box">
                <div class="profile-icon">S</div>
                <div class="profile-info">
                    <div class="name"><?php echo safeText($supName); ?></div>
                    <div class="id"><?php echo safeText($supNip); ?></div>
                </div>
            </div>
        </header>

        <?php if ($successMsg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Jadwal dadakan berhasil dibuat dan langsung aktif!
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo safeText($errorMsg); ?>
            </div>
        <?php endif; ?>

        <?php if (!$hasGroup): ?>
            <div class="alert alert-warning" style="margin-top: 20px;">
                <i class="fas fa-users-slash"></i> Anda belum membuat group. Silakan ke menu "Kelola Group" terlebih dahulu untuk mengelompokkan petugas Anda.
            </div>
        <?php elseif (empty($petugasList)): ?>
            <div class="alert alert-warning" style="margin-top: 20px;">
                <i class="fas fa-user-slash"></i> Belum ada petugas di dalam group Anda. Silakan tambahkan petugas terlebih dahulu di menu "Kelola Group".
            </div>
        <?php else: ?>
            <section class="form-box">
                <div class="form-title"><i class="fas fa-bolt"></i> FORM JADWAL DADAKAN</div>
                
                <form action="../actions/buat_jadwal_dadakan.php" method="POST" enctype="multipart/form-data" id="jadwalForm">
                    
                    <div class="form-group">
                        <label for="user_id" class="required">Pilih Petugas (Group Anda)</label>
                        <select name="user_id" id="user_id" class="form-select" required>
                            <option value="" disabled selected>-- Pilih Petugas --</option>
                            <?php foreach ($petugasList as $p): ?>
                                <option value="<?= $p['id'] ?>" data-status="<?= $p['status'] ?>">
                                    <?= safeText($p['name'] . " (" . $p['nip'] . ") - " . strtoupper($p['status'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="required">Foto Bukti Tugas / Temuan</label>
                        <div class="file-upload-wrapper">
                            <i class="fas fa-camera file-upload-icon"></i>
                            <div class="file-upload-text">Klik untuk memfoto / pilih gambar</div>
                            <!-- Support mobile camera capture -->
                            <input type="file" name="task_photo" id="task_photo" accept="image/*" capture="environment" required>
                            <img id="photoPreview" class="file-preview" alt="Preview Foto">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description" class="required">Instruksi / Detail Tugas</label>
                        <textarea id="description" name="description" class="form-textarea" rows="4" placeholder="Jelaskan apa yang harus dikerjakan dengan spesifik..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="required">Pilih Lokasi</label>
                        <div class="loc-options">
                            <label class="loc-option active" id="optGps">
                                <input type="radio" name="loc_type" value="gps" checked>
                                <i class="fas fa-location-arrow"></i> Share Lokasi Saya
                            </label>
                            <label class="loc-option" id="optMap">
                                <input type="radio" name="loc_type" value="map">
                                <i class="fas fa-map-marked-alt"></i> Pilih di Peta
                            </label>
                        </div>

                        <!-- HIDDEN FIELDS -->
                        <input type="hidden" name="latitude" id="latitude">
                        <input type="hidden" name="longitude" id="longitude">

                        <!-- GPS Container -->
                        <div id="gpsContainer" style="display:block;">
                            <div><i class="fas fa-satellite-dish" style="font-size:30px; color:#2ab667; margin-bottom:10px;"></i></div>
                            <div style="font-weight:600; color:#333; margin-bottom:10px;">Gunakan GPS perangkat Anda saat ini.</div>
                            <div id="gpsStatus" style="font-size:13px; color:#64748b; margin-bottom:10px;">Titik GPS belum ditangkap.</div>
                            <button type="button" class="btn-gps" id="btnGetGps">
                                <i class="fas fa-crosshairs"></i> Tangkap Lokasi Sekarang
                            </button>
                        </div>

                        <!-- MAP Container -->
                        <div id="mapContainer"></div>

                        <!-- Alamat Text -->
                        <div style="margin-top: 15px;">
                            <label for="location_name" class="required">Nama/Alamat Lokasi</label>
                            <input type="text" id="location_name" name="location_name" class="form-input" placeholder="Otomatis terisi atau ketik manual..." required>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn">
                        <span id="btnText"><i class="fas fa-paper-plane"></i> KIRIM JADWAL DADAKAN SEKARANG</span>
                        <span id="btnSpinner" class="loading-spinner" style="display:none;"></span>
                    </button>
                </form>
            </section>
        <?php endif; ?>

    </main>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // ======== FOTO PREVIEW ========
    const photoInput = document.getElementById('task_photo');
    const photoPreview = document.getElementById('photoPreview');
    const uploadText = document.querySelector('.file-upload-text');
    const uploadIcon = document.querySelector('.file-upload-icon');

    if(photoInput) {
        photoInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    photoPreview.src = e.target.result;
                    photoPreview.style.display = 'block';
                    uploadText.style.display = 'none';
                    uploadIcon.style.display = 'none';
                }
                reader.readAsDataURL(file);
            }
        });
    }

    // ======== LOKASI TOGGLE ========
    const optGps = document.getElementById('optGps');
    const optMap = document.getElementById('optMap');
    const radioGps = document.querySelector('input[value="gps"]');
    const radioMap = document.querySelector('input[value="map"]');
    const gpsContainer = document.getElementById('gpsContainer');
    const mapContainer = document.getElementById('mapContainer');
    
    let map = null;
    let marker = null;

    if(optGps && optMap) {
        // Init state
        gpsContainer.style.display = 'block';
        mapContainer.style.display = 'none';

        function resetLocation() {
            document.getElementById('latitude').value = '';
            document.getElementById('longitude').value = '';
            document.getElementById('location_name').value = '';
            document.getElementById('gpsStatus').innerHTML = 'Titik GPS belum ditangkap.';
        }

        optGps.addEventListener('click', function() {
            radioGps.checked = true;
            optGps.classList.add('active');
            optMap.classList.remove('active');
            gpsContainer.style.display = 'block';
            mapContainer.style.display = 'none';
            resetLocation();
        });

        optMap.addEventListener('click', function() {
            radioMap.checked = true;
            optMap.classList.add('active');
            optGps.classList.remove('active');
            gpsContainer.style.display = 'none';
            mapContainer.style.display = 'block';
            resetLocation();
            
            // Init Map lazily
            if (!map) {
                map = L.map('mapContainer').setView([-6.1390, 106.8690], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
                
                // Set boundary style map click
                map.on('click', function(e) {
                    const lat = e.latlng.lat;
                    const lng = e.latlng.lng;
                    if (marker) map.removeLayer(marker);
                    marker = L.marker([lat, lng]).addTo(map);
                    
                    document.getElementById('latitude').value = lat.toFixed(8);
                    document.getElementById('longitude').value = lng.toFixed(8);
                    
                    reverseGeocode(lat, lng);
                });
            }
            setTimeout(() => { map.invalidateSize(); }, 300);
        });
    }

    // ======== KODE Geocoding (Nominatim) ========
    function reverseGeocode(lat, lng) {
        const inp = document.getElementById('location_name');
        inp.value = 'Memuat lokasi...';
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
            .then(res => res.json())
            .then(data => {
                let locName = data.display_name;
                if (data.address) {
                    let parts = [];
                    if (data.address.road) parts.push(data.address.road);
                    if (data.address.suburb) parts.push(data.address.suburb);
                    else if (data.address.neighbourhood) parts.push(data.address.neighbourhood);
                    if (data.address.village) parts.push(data.address.village);
                    if (parts.length > 0) locName = parts.join(', ');
                }
                inp.value = locName || '';
            }).catch(e => {
                inp.value = '';
                inp.placeholder = 'Gagal memuat otomatis, silakan ketik...';
            });
    }

    // ======== TANGKAP LOKASI (GPS) ========
    const btnGetGps = document.getElementById('btnGetGps');
    if (btnGetGps) {
        btnGetGps.addEventListener('click', function() {
            const sts = document.getElementById('gpsStatus');
            if (!navigator.geolocation) {
                sts.innerHTML = '<span style="color:#dc3545;">Browser Anda tidak mendukung GPS.</span>';
                return;
            }
            
            sts.innerHTML = 'Mencari sinyal GPS... <i class="fas fa-spinner fa-spin"></i>';
            btnGetGps.disabled = true;

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    document.getElementById('latitude').value = lat.toFixed(8);
                    document.getElementById('longitude').value = lng.toFixed(8);
                    sts.innerHTML = `<span style="color:#22c55e; font-weight:600;"><i class="fas fa-check"></i> GPS Terkunci: ${lat.toFixed(6)}, ${lng.toFixed(6)}</span>`;
                    btnGetGps.disabled = false;
                    reverseGeocode(lat, lng);
                },
                function(err) {
                    sts.innerHTML = `<span style="color:#dc3545;"><i class="fas fa-times"></i> Gagal ambil GPS: ${err.message}</span>`;
                    btnGetGps.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }

    // ======== FORM VALIDATION & SUBMIT ========
    const form = document.getElementById('jadwalForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const pet = document.getElementById('user_id');
            const sel = pet.options[pet.selectedIndex];
            
            if (sel && sel.dataset.status === 'cuti') {
                e.preventDefault();
                alert('Petugas sedang cuti, tidak dapat diberikan jadwal dadakan.');
                return false;
            }

            if (!document.getElementById('latitude').value || !document.getElementById('longitude').value) {
                e.preventDefault();
                alert('Lokasi belum diset. Silakan tangkap GPS atau pilih di peta.');
                return false;
            }

            // Disable button
            document.getElementById('btnText').style.display = 'none';
            document.getElementById('btnSpinner').style.display = 'inline-block';
            document.getElementById('submitBtn').disabled = true;
        });
    }
});
</script>

</body>
</html>
