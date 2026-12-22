-- ==========================================================
-- NGUMPULCILEGON — Dashboard Admin & Moderasi Event
-- Menambah kolom permintaan perbaikan event dan tabel pengaturan platform.
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE events
    ADD COLUMN revision_note TEXT NULL AFTER rejection_reason,
    ADD COLUMN revision_requested_at DATETIME NULL AFTER revision_note,
    ADD COLUMN revision_requested_by BIGINT UNSIGNED NULL AFTER revision_requested_at,
    ADD CONSTRAINT fk_events_revision_requested_by FOREIGN KEY (revision_requested_by)
        REFERENCES users (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS platform_settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value TEXT NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key),
    CONSTRAINT fk_platform_settings_updated_by FOREIGN KEY (updated_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO platform_settings (setting_key, setting_value) VALUES
    ('site_name', 'NGUMPULCILEGON'),
    ('tagline', 'Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!'),
    ('contact_email', ''),
    ('contact_phone', ''),
    ('event_instruction', 'Pastikan event berada di wilayah Kota Cilegon, jadwal benar, dan informasi penyelenggara jelas.')
ON DUPLICATE KEY UPDATE setting_key = setting_key;
