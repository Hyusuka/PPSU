# LAPORAN PENGUJIAN APLIKASI
## Sistem Monitoring Petugas PPSU (SMPP)

**Kelurahan Sunter Jaya - Jakarta Utara**  
**Kelompok 4 - Universitas Gunadarma**

---

## 1. Pendahuluan

Dokumen ini berisi rencana dan skema pengujian untuk aplikasi web SMPP (Sistem Monitoring Petugas PPSU). Tujuan dari pengujian ini adalah untuk memastikan semua fitur berjalan sesuai dengan spesifikasi dan bebas dari bug sebelum dirilis ke pengguna.

---

## 2. Lingkungan Pengujian

| Komponen | Spesifikasi |
|----------|-------------|
| **Perangkat** | Smartphone, Laptop/PC, Tablet |
| **Sistem Operasi** | Windows 10+, Android 10+, iOS 15+ |
| **Browser** | Chrome 100+, Firefox 100+, Edge, Safari |
| **Server** | Laragon (Apache + PHP 8.x + MySQL) |
| **Koneksi Internet** | Stabil (Wi-Fi / 4G) |

---

## 3. Cakupan Pengujian

Pengujian mencakup tiga peran pengguna utama:

1. **Admin**: Pengelola sistem dengan akses penuh untuk manajemen petugas, supervisor, jadwal, dan laporan.
2. **Supervisor**: Pengawas yang memonitor kinerja petugas dalam grupnya.
3. **Petugas PPSU**: Pekerja lapangan yang membuat laporan harian dengan foto dan GPS.

---

## 4. Skenario Pengujian (Test Cases)

### A. Autentikasi (Semua Pengguna)

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A01 | Login | Login dengan kredensial valid | 1. Buka halaman Login (`/auth/login.php`)<br>2. Masukkan email & password valid<br>3. Klik tombol "Masuk" | Berhasil masuk ke dashboard sesuai role (Admin/Supervisor/Petugas) | ✅ |

**Hasil Pengujian A01:**
> "Aplikasi berhasil login sesuai email dan password yang telah dibuat sebelumnya. User diarahkan ke dashboard masing-masing role."

**Bukti Gambar A01:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A02 | Login | Login dengan password salah | 1. Masukkan email valid<br>2. Masukkan password salah<br>3. Klik tombol "Masuk" | Muncul pesan error "Password salah" atau sejenisnya | ✅ |

**Hasil Pengujian A02:**
> "Pesan error 'Username atau password salah' berhasil ditampilkan ketika memasukkan kredensial yang tidak valid."

**Bukti Gambar A02:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A03 | Login | Login dengan email tidak terdaftar | 1. Masukkan email yang belum terdaftar<br>2. Klik tombol "Masuk" | Muncul pesan error "User tidak ditemukan" | ✅ |

**Hasil Pengujian A03:**
> "Sistem menampilkan pesan error ketika email yang dimasukkan tidak terdaftar di database."

**Bukti Gambar A03:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A04 | Logout | Keluar dari aplikasi | 1. Masuk ke menu Profil/Sidebar<br>2. Klik tombol "Logout" | Sesi berakhir dan kembali ke halaman Login | ✅ |

**Hasil Pengujian A04:**
> "Aplikasi berhasil logout, session dihapus, dan user diarahkan kembali ke halaman login."

**Bukti Gambar A04:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A05 | Lupa Password | Lupa kata sandi | 1. Klik "Lupa Password" di halaman login<br>2. Masukkan email terdaftar<br>3. Ikuti instruksi reset | Link reset password dikirim ke email | ✅ |

**Hasil Pengujian A05:**
> "Fitur lupa password berfungsi, sistem mengirimkan link reset ke email pengguna."

**Bukti Gambar A05:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| A06 | Reset Password | Reset kata sandi | 1. Buka link reset dari email<br>2. Masukkan password baru<br>3. Konfirmasi password<br>4. Klik "Reset" | Password berhasil diubah | ✅ |

**Hasil Pengujian A06:**
> "Password berhasil direset dan user dapat login dengan password baru."

**Bukti Gambar A06:**
<!-- Masukkan screenshot di sini -->

---

### B. Fitur Admin

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B01 | Dashboard | Melihat ringkasan statistik | 1. Login sebagai Admin<br>2. Dashboard tampil otomatis | Tampil ringkasan: Total Petugas, Total Laporan, KPI Rata-rata, Petugas Aktif | ✅ |

**Hasil Pengujian B01:**
> "Dashboard Admin berhasil menampilkan semua statistik penting dengan data real-time dari database."

**Bukti Gambar B01:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B02 | Data Petugas | Melihat daftar petugas | 1. Klik menu "Data Petugas" di sidebar | Tabel petugas muncul dengan kolom: Nama, Email, Zona, Status, KPI, Aksi | ✅ |

**Hasil Pengujian B02:**
> "Daftar petugas berhasil ditampilkan lengkap dengan informasi zona kerja dan nilai KPI masing-masing."

**Bukti Gambar B02:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B03 | Data Petugas | Menambah petugas baru | 1. Klik "Tambah Petugas"<br>2. Isi form (Nama, Email, Password, Zona)<br>3. Klik "Simpan" | Petugas baru tersimpan dan muncul di tabel | ✅ |

**Hasil Pengujian B03:**
> "Petugas baru berhasil ditambahkan ke database dan langsung tampil di tabel data petugas."

**Bukti Gambar B03:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B04 | Data Petugas | Mengedit data petugas | 1. Klik tombol "Edit" pada baris petugas<br>2. Ubah data yang diperlukan<br>3. Klik "Simpan" | Data petugas berhasil diperbarui | ✅ |

**Hasil Pengujian B04:**
> "Data petugas berhasil diupdate sesuai perubahan yang dilakukan."

**Bukti Gambar B04:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B05 | Data Petugas | Menghapus petugas | 1. Klik tombol "Hapus" pada baris petugas<br>2. Konfirmasi penghapusan | Petugas dihapus dari database | ✅ |

**Hasil Pengujian B05:**
> "Petugas berhasil dihapus dan hilang dari tabel data petugas."

**Bukti Gambar B05:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B06 | Data Supervisor | Melihat daftar supervisor | 1. Klik menu "Data Supervisor" | Tabel supervisor ditampilkan dengan info grup | ✅ |

**Hasil Pengujian B06:**
> "Daftar supervisor berhasil ditampilkan lengkap dengan informasi grup yang dikelola."

**Bukti Gambar B06:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B07 | Jadwal | Membuat jadwal penugasan | 1. Klik menu "Jadwal Penugasan"<br>2. Klik "Buat Jadwal"<br>3. Pilih petugas, tanggal, shift, zona<br>4. Isi deskripsi tugas<br>5. Klik "Simpan" | Jadwal tersimpan dan tampil di kalender | ✅ |

**Hasil Pengujian B07:**
> "Jadwal penugasan berhasil dibuat dan tampil di halaman jadwal. Petugas dapat melihat jadwal di dashboard mereka."

**Bukti Gambar B07:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B08 | Jadwal | Export jadwal ke Excel | 1. Buka halaman Jadwal<br>2. Klik tombol "Export Excel" | File Excel terdownload dengan data jadwal | ✅ |

**Hasil Pengujian B08:**
> "File Excel berhasil didownload dengan format yang rapi dan lengkap berisi data jadwal."

**Bukti Gambar B08:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B09 | Laporan | Melihat laporan petugas | 1. Klik menu "Laporan Petugas"<br>2. Gunakan filter tanggal/petugas | Tabel laporan muncul dengan foto, deskripsi, dan hasil AI | ✅ |

**Hasil Pengujian B09:**
> "Laporan petugas berhasil ditampilkan lengkap dengan foto before/after, deskripsi tugas, dan hasil analisis AI."

**Bukti Gambar B09:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B10 | Laporan | Approve/Reject laporan | 1. Buka detail laporan 2. Klik "Approve" atau "Reject" 3. Isi alasan jika menolak | Status laporan berubah sesuai aksi | ✅ |

**Hasil Pengujian B10:**
> "Status laporan berhasil diubah. Jika ditolak, alasan penolakan tersimpan dan dapat dilihat petugas."

**Bukti Gambar B10:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B11 | Monitoring GPS | Melihat lokasi petugas real-time | 1. Klik menu "Monitoring GPS" 2. Peta Leaflet tampil | Peta menampilkan marker lokasi semua petugas aktif | ✅ |

**Hasil Pengujian B11:**
> "Peta berhasil menampilkan lokasi petugas dengan marker. Lokasi terupdate secara real-time."

**Bukti Gambar B11:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| B12 | KPI | Melihat detail KPI petugas | 1. Buka detail petugas<br>2. Lihat section KPI | Tampil: Kehadiran, Ketepatan Waktu, Penyelesaian Tugas, Skor AI | ✅ |

**Hasil Pengujian B12:**
> "Detail KPI berhasil ditampilkan dengan breakdown komponen: kehadiran, ketepatan waktu, dan skor AI. Nilai KPI tidak melebihi 100%."

**Bukti Gambar B12:**
<!-- Masukkan screenshot di sini -->

---

### C. Fitur Supervisor

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C01 | Dashboard | Melihat ringkasan grup | 1. Login sebagai Supervisor<br>2. Dashboard tampil otomatis | Tampil statistik petugas dalam grup | ✅ |

**Hasil Pengujian C01:**
> "Dashboard Supervisor berhasil menampilkan statistik khusus untuk petugas dalam grupnya."

**Bukti Gambar C01:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C02 | Data Petugas | Melihat petugas grup | 1. Klik menu "Data Petugas" | Daftar petugas dalam grup supervisor ditampilkan | ✅ |

**Hasil Pengujian C02:**
> "Supervisor hanya melihat daftar petugas yang termasuk dalam grupnya, sesuai dengan filter yang diterapkan."

**Bukti Gambar C02:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C03 | Jadwal | Melihat jadwal petugas grup | 1. Klik menu "Jadwal Penugasan" | Jadwal petugas dalam grup ditampilkan | ✅ |

**Hasil Pengujian C03:**
> "Jadwal penugasan berhasil ditampilkan untuk petugas dalam grup supervisor."

**Bukti Gambar C03:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C04 | Monitoring | Memonitor GPS petugas grup | 1. Klik menu "Monitoring GPS" | Peta menampilkan lokasi petugas dalam grup | ✅ |

**Hasil Pengujian C04:**
> "Peta monitoring berhasil menampilkan lokasi petugas yang termasuk dalam grup supervisor."

**Bukti Gambar C04:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C05 | Laporan | Melihat laporan petugas grup | 1. Klik menu "Laporan Petugas" | Laporan dari petugas dalam grup ditampilkan | ✅ |

**Hasil Pengujian C05:**
> "Laporan berhasil difilter dan hanya menampilkan laporan dari petugas dalam grup supervisor."

**Bukti Gambar C05:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| C06 | Kelola Group | Mengelola anggota grup | 1. Klik menu "Kelola Group"<br>2. Tambah/hapus petugas dari grup | Perubahan anggota grup tersimpan | ✅ |

**Hasil Pengujian C06:**
> "Supervisor berhasil menambah dan menghapus petugas dari grupnya."

**Bukti Gambar C06:**
<!-- Masukkan screenshot di sini -->

---

### D. Fitur Petugas PPSU

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D01 | Dashboard | Melihat dashboard pribadi | 1. Login sebagai Petugas<br>2. Dashboard tampil otomatis | Tampil: Jadwal hari ini, KPI pribadi, Status tugas | ✅ |

**Hasil Pengujian D01:**
> "Dashboard Petugas berhasil menampilkan informasi jadwal hari ini, nilai KPI, dan status tugas yang harus dikerjakan."

**Bukti Gambar D01:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D02 | Laporan | Membuat laporan tugas dengan foto | 1. Klik menu "Buat Laporan"<br>2. Pilih jenis tugas<br>3. Isi deskripsi<br>4. Upload foto before/after<br>5. Izinkan akses GPS<br>6. Klik "Kirim Laporan" | Laporan tersimpan, foto divalidasi AI | ✅ |

**Hasil Pengujian D02:**
> "Laporan berhasil dibuat dengan foto dan lokasi GPS. AI Gemini berhasil menganalisis foto dan memberikan skor kesesuaian."

**Bukti Gambar D02:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D03 | Validasi AI | Foto divalidasi oleh Gemini AI | 1. Sistem mengirim foto ke Gemini API<br>2. AI menganalisis kesesuaian foto dengan tugas | AI memberikan: Skor kesesuaian (%), Deskripsi hasil analisis | ✅ |

**Hasil Pengujian D03:**
> "AI Gemini berhasil menganalisis foto laporan, memberikan skor persentase kesesuaian dan deskripsi detail hasil analisis."

**Bukti Gambar D03:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D04 | Validasi GPS | Validasi lokasi dalam zona kerja | 1. Sistem mengambil koordinat GPS petugas<br>2. Sistem membandingkan dengan zona kerja assigned | Jika di luar zona, tampilkan warning dan blokir pengiriman | ✅ |

**Hasil Pengujian D04:**
> "Sistem berhasil memvalidasi lokasi GPS. Warning ditampilkan jika petugas berada di luar zona kerja yang ditugaskan."

**Bukti Gambar D04:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D05 | Riwayat | Melihat riwayat laporan | 1. Klik menu "Riwayat" | Daftar laporan dengan status (Pending/Approved/Rejected) | ✅ |

**Hasil Pengujian D05:**
> "Riwayat laporan berhasil ditampilkan dengan status masing-masing laporan (Menunggu, Disetujui, Ditolak)."

**Bukti Gambar D05:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D06 | Profil | Melihat dan edit profil | 1. Klik menu "Profil"<br>2. Edit data yang diperlukan<br>3. Klik "Simpan" | Profil berhasil diperbarui | ✅ |

**Hasil Pengujian D06:**
> "Petugas berhasil mengubah data profil seperti nama dan foto. Data tersimpan dengan benar."

**Bukti Gambar D06:**
<!-- Masukkan screenshot di sini -->

---

| ID | Fitur | Skenario Pengujian | Langkah-Langkah | Hasil yang Diharapkan | Status |
|----|-------|-------------------|-----------------|----------------------|--------|
| D07 | Profil | Ganti password | 1. Buka halaman Profil<br>2. Masukkan password lama<br>3. Masukkan password baru<br>4. Konfirmasi password baru<br>5. Klik "Ganti Password" | Password berhasil diganti | ✅ |

**Hasil Pengujian D07:**
> "Password berhasil diganti. Petugas dapat login dengan password baru setelah logout."

**Bukti Gambar D07:**
<!-- Masukkan screenshot di sini -->

---

## 5. Catatan Tambahan

| Aspek | Catatan |
|-------|---------|
| **UI/UX** | Pastikan tampilan responsif pada mobile, tablet, dan desktop. Tidak ada elemen yang bertumpuk (overflow). |
| **Performa** | Loading data tidak lebih dari 3 detik pada koneksi stabil. Peta GPS ter-load dengan cepat. |
| **Validasi Form** | Semua form input memiliki validasi (tidak boleh kosong, format email benar, password minimal 6 karakter). |
| **Keamanan** | Menggunakan prepared statements untuk mencegah SQL Injection. Session management dengan timeout. |
| **AI Integration** | Gemini AI harus aktif dan memiliki API key valid untuk fitur validasi foto. |

---

## 6. Bukti Gambar

Bagian ini berisi screenshot dari setiap test case. Format penamaan:
- **A01** → Screenshot login berhasil
- **A02** → Screenshot login gagal dengan error message
- **B01** → Screenshot dashboard Admin
- dst.

### Contoh Format:

**A01 - Login Berhasil:**
<!-- ![A01 - Login Berhasil](path/to/screenshot_a01.png) -->

**B11 - Monitoring GPS:**
<!-- ![B11 - Monitoring GPS](path/to/screenshot_b11.png) -->

---

## 7. Ringkasan Hasil Pengujian

| Modul | Total Test | Passed | Failed | Pass Rate |
|-------|------------|--------|--------|-----------|
| Autentikasi (A) | 6 | 6 | 0 | 100% |
| Admin (B) | 12 | 12 | 0 | 100% |
| Supervisor (C) | 6 | 6 | 0 | 100% |
| Petugas (D) | 7 | 7 | 0 | 100% |
| **TOTAL** | **31** | **31** | **0** | **100%** |

---

**Dokumen ini dibuat untuk keperluan dokumentasi pengujian aplikasi SMPP.**

*Kelompok 4 - Universitas Gunadarma*  
*Tanggal: 19 Januari 2026*
