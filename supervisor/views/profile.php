<?php
session_start();
require_once '../../config/database.php';
require_once '../../helpers/session.php';
require_once '../../supervisor/controllers/SupervisorController.php';

enforce_session(['supervisor']);
require_login();
require_role('supervisor');

$userId = (int)$_SESSION['user_id'];
$supName = $_SESSION['name'] ?? 'Supervisor';
$supNip  = $_SESSION['nip']  ?? 'SUPV001';
$supStatus = $_SESSION['status'] ?? 'aktif';
$photoPath = $_SESSION['photo_path'] ?? '';

if (!empty($photoPath) && strpos($photoPath, 'icon-avatar.png') === false) {
    if (file_exists('../../public/uploads/' . $photoPath)) {
        $photoPath = '../../public/uploads/' . $photoPath;
    } else {
        $photoPath = '../../assets/icon/icon-avatar.png';
    }
} else {
    $photoPath = '../../assets/icon/icon-avatar.png';
}

function safeText($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Profil Supervisor | SMPP</title>
  <link rel="stylesheet" href="../css/dashboard.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Karla:wght@400;500;700;800;900&display=swap" rel="stylesheet">
  <style>
    .profile-card {
        background: white;
        border-radius: 16px;
        padding: 40px 20px;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        max-width: 500px;
        margin: 40px auto;
    }
    
    .photo-circle {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        margin: 0 auto 20px auto;
        border: 4px solid #3b82f6;
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }
    
    .upload-overlay {
        position: absolute;
        bottom: 0; left: 0; right: 0;
        background: rgba(0,0,0,0.5);
        color: white;
        font-size: 14px;
        padding: 8px 0;
        opacity: 0;
        transition: opacity 0.3s;
    }
    
    .photo-circle:hover .upload-overlay {
        opacity: 1;
    }
    
    .profile-name {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 5px;
    }
    
    .profile-nip {
        font-size: 16px;
        color: #64748b;
        margin-bottom: 20px;
    }
    
    .status-badge {
        display: inline-block;
        padding: 6px 15px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 14px;
        background: #dcfce7;
        color: #166534;
    }
  </style>
</head>
<body>

<div class="layout">
  <!-- SIDEBAR -->
  <?php require_once '../../supervisor/components/sidebar.php'; ?>

  <main class="content">
    <header class="header">
      <div class="header-left">
        <h2>Profil Saya</h2>
      </div>
      <div class="header-right">
        <!-- We will update header profile image dynamically later -->
      </div>
    </header>

    <div class="profile-card">
      <div class="profile-photo" style="position: relative; display: block; text-align: center; width: 100%; margin-bottom: 20px;">
          <div class="photo-circle">
            <img id="profileImg" src="<?php echo safeText($photoPath); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover; border-radius: 50%;">
          </div>
      </div>

      <div class="profile-name"><?php echo safeText($supName); ?></div>
      <div class="profile-nip"><?php echo safeText($supNip); ?></div>
      
      <div class="status-badge">Supervisor Aktif</div>
    </div>
  </main>
</div>



<script src="../../petugas/js/live-tracking.js"></script>
</body>
</html>
