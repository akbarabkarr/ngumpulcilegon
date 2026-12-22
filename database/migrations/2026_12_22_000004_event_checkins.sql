-- ==========================================================
-- NGUMPULCILEGON - Tahap 8: Check-in Peserta & Pengelolaan Acara
-- Mencatat setiap percobaan check-in (berhasil maupun gagal) sebagai audit kehadiran.
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS event_checkin_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT UNSIGNED NOT NULL,
    registration_id BIGINT UNSIGNED NULL,
    performed_by BIGINT UNSIGNED NULL,
    method ENUM('qr', 'manual') NOT NULL,
    result ENUM('success', 'failed') NOT NULL,
    failure_reason VARCHAR(60) NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_checkin_logs_event_created (event_id, created_at),
    KEY idx_checkin_logs_registration (registration_id),
    KEY idx_checkin_logs_performer (performed_by),
    CONSTRAINT fk_checkin_logs_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE,
    CONSTRAINT fk_checkin_logs_registration FOREIGN KEY (registration_id)
        REFERENCES registrations (id) ON DELETE SET NULL,
    CONSTRAINT fk_checkin_logs_performer FOREIGN KEY (performed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
