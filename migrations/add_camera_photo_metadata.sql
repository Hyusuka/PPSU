-- Migration: Add camera photo metadata columns to report_photos
-- Date: 2026-03-19

ALTER TABLE report_photos
  ADD COLUMN location_text VARCHAR(255) NULL AFTER longitude,
  ADD COLUMN photo_timestamp DATETIME NULL AFTER location_text;
