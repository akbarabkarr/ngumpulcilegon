-- ==========================================================
-- NGUMPULCILEGON — Nonsense Content Detection
-- Menambah jenis alasan penolakan pada riwayat moderasi:
-- forbidden (kata terlarang), nonsense (teks acak), minimum
-- (informasi minimum tidak terpenuhi).
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE event_moderation_logs
    ADD COLUMN reason_type VARCHAR(40) NULL AFTER result,
    ADD KEY idx_event_moderation_logs_reason_type (reason_type);
