-- =========================================================
-- MIGRATION: Update status ENUM from old to new 4-status system
-- 
-- OLD: ENUM('aktif', 'nonaktif', 'cuti') DEFAULT 'aktif'
-- NEW: ENUM('online', 'offline', 'nonaktif', 'cuti') DEFAULT 'offline'
--
-- 'aktif' → 'offline' (saat pertama kali login, petugas mulai dengan status offline)
-- 'online' = sedang bekerja (tombol Start ditekan)
-- 'offline' = tidak sedang bekerja tapi akun aktif (tombol Stop ditekan / default)
-- 'nonaktif' = dinonaktifkan oleh admin
-- 'cuti' = sedang cuti
-- =========================================================

-- Step 1: Add new values to ENUM (MySQL needs full ENUM redefinition)
ALTER TABLE users 
  MODIFY COLUMN status ENUM('aktif', 'online', 'offline', 'nonaktif', 'cuti') NOT NULL DEFAULT 'offline';

-- Step 2: Convert existing 'aktif' users to 'offline'
UPDATE users SET status = 'offline' WHERE status = 'aktif';

-- Step 3: Remove 'aktif' from ENUM (final state)
ALTER TABLE users 
  MODIFY COLUMN status ENUM('online', 'offline', 'nonaktif', 'cuti') NOT NULL DEFAULT 'offline';

-- =========================================================
-- Camera photo metadata columns (from previous migration)
-- =========================================================
ALTER TABLE report_photos
  ADD COLUMN IF NOT EXISTS location_text VARCHAR(255) NULL AFTER longitude;

ALTER TABLE report_photos
  ADD COLUMN IF NOT EXISTS photo_timestamp DATETIME NULL AFTER location_text;
