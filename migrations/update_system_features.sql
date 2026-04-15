-- =========================================================
-- MIGRATION: Sistem Terpadu Updates
-- =========================================================

-- 1. Modify Schedules Unique Index
-- Hapus index lama yang membatasi 1 jadwal per jam
ALTER TABLE schedules DROP INDEX unique_schedule;

-- Tambah index baru: memungkinkan jam sama asal zone/RW berbeda atau deskripsi berbeda
ALTER TABLE schedules ADD UNIQUE KEY unique_schedule_new (user_id, work_date, shift_start, zone_id, description(100));

-- 2. Update KPI Config Default Weights
-- Set to Kehadiran 65%, Cepat/Penyelesaian 25%, Ketepatan 10%
UPDATE kpi_configs 
SET weight_presence = 65.00, weight_completion = 25.00, weight_punctuality = 10.00, weight_other = 0.00
WHERE id = 1; -- Assuming there's a default config

-- Set default values for future ones via ALter Table
ALTER TABLE kpi_configs 
    MODIFY COLUMN weight_presence DECIMAL(5,2) NOT NULL DEFAULT 65.00,
    MODIFY COLUMN weight_completion DECIMAL(5,2) NOT NULL DEFAULT 25.00,
    MODIFY COLUMN weight_punctuality DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    MODIFY COLUMN weight_other DECIMAL(5,2) NOT NULL DEFAULT 0.00;

