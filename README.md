<p align="center">
  <img src="assets/icon/icon-kelurahan.png" alt="SMPP Logo" width="100" />
</p>

<h1 align="center">🏙️ SMPP — Sistem Monitoring Petugas PPSU</h1>

<p align="center">
  <strong>Aplikasi web monitoring real-time untuk Petugas Penanganan Prasarana dan Sarana Umum (PPSU)</strong><br/>
  <em>Kelurahan Sunter Jaya, Jakarta Utara</em>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/MySQL-8.0-00758F?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  <img src="https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript" />
  <img src="https://img.shields.io/badge/Gemini_AI-API-4285F4?style=for-the-badge&logo=google&logoColor=white" alt="Gemini AI" />
  <img src="https://img.shields.io/badge/Leaflet-Maps-199900?style=for-the-badge&logo=leaflet&logoColor=white" alt="Leaflet" />
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License" />
</p>

<p align="center">
  <a href="#-fitur-unggulan">Fitur</a> •
  <a href="#-arsitektur">Arsitektur</a> •
  <a href="#-instalasi">Instalasi</a> •
  <a href="#-penggunaan">Penggunaan</a> •
  <a href="#️-tech-stack">Tech Stack</a> •
  <a href="#-tim-pengembang">Tim</a>
</p>

---

## 📖 Tentang Project

**SMPP (Sistem Monitoring Petugas PPSU)** adalah aplikasi berbasis web yang dirancang untuk memantau dan mengelola kegiatan serta kinerja Petugas PPSU di Kelurahan Sunter Jaya secara **real-time**. Aplikasi ini dikembangkan sebagai bagian dari **Program Pengabdian Masyarakat Universitas Gunadarma** — Fakultas Teknologi Industri.

Sistem ini menyediakan solusi komprehensif mulai dari **pelacakan GPS**, **validasi foto dengan AI**, hingga **penilaian KPI otomatis** untuk meningkatkan transparansi dan efisiensi kerja petugas di lapangan.

---

## ✨ Fitur Unggulan

### 📍 GPS Live Tracking
> Pantau lokasi petugas secara real-time dengan teknologi GPS. Admin & Supervisor dapat melihat posisi seluruh petugas di peta interaktif Leaflet.

### 🤖 AI Photo Validation (Google Gemini)
> Validasi foto laporan kerja menggunakan **Google Gemini AI** untuk memastikan keaslian dan kesesuaian foto dengan tugas yang diberikan.

### 📊 KPI & Performance Tracking
> Hitung dan pantau **Key Performance Indicator** petugas secara otomatis berdasarkan:
> - ✅ Tingkat kehadiran (*presence rate*)
> - ⏱️ Ketepatan waktu (*punctuality rate*)
> - 📋 Penyelesaian tugas (*completion rate*)

### 📅 Manajemen Jadwal Penugasan
> Kelola jadwal kerja petugas dengan mudah — atur shift, zona kerja, koordinat lokasi, dan deskripsi tugas secara terpusat.

### 🚀 4-Status Work System
> Alur kerja petugas yang terstruktur:
> ```
> Belum Mulai → OTW ke Tujuan → Sedang Mengerjakan → Selesai
> ```

### 📑 Export Laporan ke Excel
> Export laporan kerja lengkap beserta foto dan deskripsi AI ke format Excel untuk dokumentasi dan evaluasi.

### 👥 Multi-Role Access Control
| Role | Akses |
|------|-------|
| **Admin** | Full control — kelola petugas, jadwal, laporan, KPI, zona |
| **Supervisor** | Monitoring grup petugas, buat jadwal dadakan, approve/reject laporan |
| **Petugas** | Dashboard personal, input laporan harian, GPS tracking |

---

## 🏗 Arsitektur

```
PPSU/
├── 📁 admin/                 # Panel Admin
│   ├── components/           # Sidebar & shared components
│   ├── controllers/          # JadwalController, PetugasController, ReportController
│   ├── css/                  # Stylesheet admin
│   └── views/                # Dashboard, data petugas, jadwal, laporan, KPI
│
├── 📁 supervisor/            # Panel Supervisor
│   ├── actions/              # Approve/reject, jadwal dadakan
│   ├── components/           # Sidebar supervisor
│   ├── controllers/          # SupervisorController, WorkController
│   ├── css/                  # Stylesheet supervisor
│   └── views/                # Dashboard, monitoring, kelola grup
│
├── 📁 petugas/               # Panel Petugas
│   ├── controllers/          # PetugasController
│   ├── css/                  # Stylesheet petugas
│   ├── js/                   # Live tracking JS
│   └── views/                # Dashboard, jadwal, laporan, riwayat, profil
│
├── 📁 api/                   # REST API Endpoints
│   ├── gps/                  # Update & get location, route tracking
│   ├── reports/              # Submit laporan kerja
│   ├── schedule/             # Update work status
│   └── upload/               # Upload foto (camera, profile, report)
│
├── 📁 auth/                  # Autentikasi
│   ├── css/                  # Stylesheet login
│   ├── login.php             # Halaman login
│   ├── logout.php            # Logout handler
│   └── lupa-password.php     # Reset password flow
│
├── 📁 config/                # Konfigurasi
│   └── database.php          # Singleton PDO connection (.env based)
│
├── 📁 helpers/               # Helper functions
│   ├── geometry.php          # Kalkulasi jarak GPS
│   └── session.php           # Session management
│
├── 📁 assets/                # Static assets (icons, images)
├── 📁 public/                # Public files (JS, uploads)
├── 📁 migrations/            # Database migrations
├── 📁 scripts/               # Utility scripts
│
├── 📄 index.php              # Landing page / Homepage
├── 📄 install.php            # Installation script
├── 📄 .env                   # Environment variables (not tracked)
└── 📄 .gitignore
```

---

## 🚀 Instalasi

### Prasyarat

| Requirement | Versi Minimum |
|-------------|---------------|
| PHP | 7.4+ |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Web Server | Apache / Nginx / Laragon |
| PHP Extensions | `pdo`, `pdo_mysql`, `gd`, `json`, `mbstring` |

### Langkah Instalasi

**1. Clone Repository**
```bash
git clone https://github.com/Hyusuka/PPSU.git
cd PPSU
```

**2. Konfigurasi Environment**
```bash
# Salin dan sesuaikan file environment
cp .env.example .env
```

Edit file `.env` sesuai konfigurasi lokal Anda:
```env
# Database
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=pp_su
DB_USER=root
DB_PASS=

# Application
APP_TIMEZONE=Asia/Jakarta

# Gemini AI (dapatkan di https://makersuite.google.com/app/apikey)
GEMINI_API_KEY=your_api_key_here
```

**3. Setup Database**

```bash
# Buat database
mysql -u root -e "CREATE DATABASE pp_su CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema
mysql -u root pp_su < siap_hosting.sql

# (Opsional) Import data seed
mysql -u root pp_su < seed_users.sql
mysql -u root pp_su < seed_zones.sql
```

**4. Buat Direktori Upload**
```bash
mkdir -p public/uploads/users
mkdir -p public/uploads/reports
mkdir -p public/uploads/zones
mkdir -p public/uploads/temp
```

**5. Jalankan Aplikasi**

Jika menggunakan **Laragon**, cukup letakkan folder di `C:\laragon\www\PPSU` dan akses:
```
http://ppsu.test
```

Atau gunakan PHP built-in server:
```bash
php -S localhost:8000
```

---

## 💻 Penggunaan

### Login Default
| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |

> ⚠️ **Penting:** Segera ubah password default setelah login pertama!

### Alur Kerja Petugas

```mermaid
graph LR
    A[🔐 Login] --> B[📱 Dashboard]
    B --> C[▶️ Start / Online]
    C --> D[🚗 OTW ke Tujuan]
    D --> E[🔨 Sedang Mengerjakan]
    E --> F[📸 Upload Foto Laporan]
    F --> G[🤖 Validasi AI]
    G --> H[✅ Selesai]
    H --> I[⏹️ Stop / Offline]
```

### Alur Kerja Admin/Supervisor

```mermaid
graph LR
    A[🔐 Login] --> B[📊 Dashboard]
    B --> C[👥 Kelola Petugas]
    B --> D[📅 Buat Jadwal]
    B --> E[📍 Monitoring GPS]
    B --> F[📋 Review Laporan]
    F --> G{Validasi}
    G -->|Approve| H[✅ Disetujui]
    G -->|Reject| I[❌ Ditolak]
    B --> J[📈 Lihat KPI]
```

---

## 🛠️ Tech Stack

<table>
  <tr>
    <td align="center" width="120">
      <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/php/php-original.svg" width="48" height="48" alt="PHP" />
      <br /><strong>PHP</strong>
      <br /><sub>Backend</sub>
    </td>
    <td align="center" width="120">
      <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/mysql/mysql-original.svg" width="48" height="48" alt="MySQL" />
      <br /><strong>MySQL</strong>
      <br /><sub>Database</sub>
    </td>
    <td align="center" width="120">
      <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/javascript/javascript-original.svg" width="48" height="48" alt="JavaScript" />
      <br /><strong>JavaScript</strong>
      <br /><sub>Frontend Logic</sub>
    </td>
    <td align="center" width="120">
      <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/html5/html5-original.svg" width="48" height="48" alt="HTML5" />
      <br /><strong>HTML5</strong>
      <br /><sub>Structure</sub>
    </td>
    <td align="center" width="120">
      <img src="https://cdn.jsdelivr.net/gh/devicons/devicon/icons/css3/css3-original.svg" width="48" height="48" alt="CSS3" />
      <br /><strong>CSS3</strong>
      <br /><sub>Styling</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="120">
      <img src="https://www.gstatic.com/lamda/images/gemini_sparkle_v002_d4735304ff6292a690b6.svg" width="48" height="48" alt="Gemini" />
      <br /><strong>Gemini AI</strong>
      <br /><sub>Photo Validation</sub>
    </td>
    <td align="center" width="120">
      <img src="https://leafletjs.com/docs/images/logo.png" width="48" height="48" alt="Leaflet" />
      <br /><strong>Leaflet</strong>
      <br /><sub>Maps</sub>
    </td>
    <td align="center" width="120">
      <br />🌐
      <br /><strong>REST API</strong>
      <br /><sub>GPS & Upload</sub>
    </td>
    <td align="center" width="120">
      <br />📊
      <br /><strong>PDO</strong>
      <br /><sub>Database Layer</sub>
    </td>
    <td align="center" width="120">
      <br />🔒
      <br /><strong>CSRF</strong>
      <br /><sub>Security</sub>
    </td>
  </tr>
</table>

---

## 🔒 Keamanan

- ✅ **CSRF Protection** — Token anti-CSRF pada setiap form
- ✅ **Prepared Statements** — PDO prepared statements untuk mencegah SQL Injection
- ✅ **Session Management** — Autentikasi berbasis session dengan role-based access
- ✅ **Input Sanitization** — `htmlspecialchars()` pada semua output
- ✅ **Environment Variables** — Credentials disimpan di `.env` (tidak di-track git)
- ✅ **Password Hashing** — Bcrypt hashing untuk password

---

## 👥 Tim Pengembang

<table>
  <tr>
    <td align="center" width="180">
      <strong>Davin Aprilio Sianturi</strong>
      <br /><sub>📋 Project Manager</sub>
      <br /><sub>NPM: 50422391</sub>
    </td>
    <td align="center" width="180">
      <strong>Maiharsa Muara</strong>
      <br /><sub>🎨 Software Analyst & Design</sub>
      <br /><sub>NPM: 50422849</sub>
    </td>
    <td align="center" width="180">
      <strong>Juan Wens S. Rahawarin</strong>
      <br /><sub>💻 Programmer</sub>
      <br /><sub>NPM: 50422759</sub>
    </td>
  </tr>
  <tr>
    <td align="center" width="180">
      <strong>Dimas Adi Peradana</strong>
      <br /><sub>🧪 Tester</sub>
      <br /><sub>NPM: 50422849</sub>
    </td>
    <td align="center" width="180">
      <strong>Andika Prasetya</strong>
      <br /><sub>📝 Technical Writer</sub>
      <br /><sub>NPM: 50422849</sub>
    </td>
    <td align="center" width="180">
    </td>
  </tr>
</table>

<p align="center">
  <strong>Kelompok 4</strong> — Universitas Gunadarma
  <br />Fakultas Teknologi Industri
  <br />Program Pengabdian Masyarakat
</p>

---

## 📄 Lisensi

Project ini dikembangkan untuk keperluan akademik dan pengabdian masyarakat oleh **Universitas Gunadarma**.

---

<p align="center">
  <sub>Dibuat dengan ❤️ oleh Kelompok 4 — Universitas Gunadarma © 2026</sub>
</p>
