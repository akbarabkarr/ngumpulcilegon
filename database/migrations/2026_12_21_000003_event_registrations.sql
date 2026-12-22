-- ==========================================================
-- NGUMPULCILEGON - Tahap 7: Pendaftaran Event & Event Pass
-- Menambah metode check-in per event dan penyimpanan token terenkripsi.
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE events
    ADD COLUMN checkin_method ENUM('qr', 'manual') NOT NULL DEFAULT 'qr' AFTER registration_deadline;

ALTER TABLE event_passes
    ADD COLUMN token_encrypted TEXT NULL AFTER token_hash;
