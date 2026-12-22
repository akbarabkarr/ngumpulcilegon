-- ==========================================================
-- NGUMPULCILEGON — Multi-Platform Organizer Contact
-- Menyimpan kontak penyelenggara per event (relasi satu-ke-banyak).
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS event_contacts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT UNSIGNED NOT NULL,
    contact_type ENUM('email', 'whatsapp', 'phone', 'instagram', 'tiktok', 'facebook', 'x', 'youtube', 'website') NOT NULL,
    contact_value VARCHAR(255) NOT NULL,
    contact_url VARCHAR(500) NOT NULL,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_event_contacts_event (event_id, display_order, id),
    CONSTRAINT fk_event_contacts_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
