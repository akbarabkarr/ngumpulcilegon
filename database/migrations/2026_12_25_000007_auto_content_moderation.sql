-- ==========================================================
-- NGUMPULCILEGON — Automatic Content Moderation
-- Menambah daftar kata/frasa terlarang dan riwayat moderasi
-- konten otomatis untuk event.
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS moderation_forbidden_words (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phrase VARCHAR(190) NOT NULL,
    normalized VARCHAR(190) NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'umum',
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_moderation_forbidden_words_normalized (normalized),
    KEY idx_moderation_forbidden_words_category (category),
    CONSTRAINT fk_moderation_forbidden_words_created_by FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_moderation_forbidden_words_updated_by FOREIGN KEY (updated_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_moderation_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    result ENUM('approved', 'rejected') NOT NULL,
    matched_terms JSON NULL,
    matched_fields JSON NULL,
    reason TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_event_moderation_logs_event (event_id, created_at),
    KEY idx_event_moderation_logs_result (result, created_at),
    KEY idx_event_moderation_logs_user (user_id, created_at),
    CONSTRAINT fk_event_moderation_logs_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE,
    CONSTRAINT fk_event_moderation_logs_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO moderation_forbidden_words (phrase, normalized, category) VALUES
    ('bajingan', 'bajingan', 'kasar'),
    ('keparat', 'keparat', 'kasar'),
    ('bangsat', 'bangsat', 'kasar'),
    ('kampret', 'kampret', 'kasar'),
    ('goblok', 'goblok', 'kasar'),
    ('bodoh', 'bodoh', 'kasar'),
    ('tolol', 'tolol', 'kasar'),
    ('bloon', 'blon', 'kasar'),
    ('bego', 'bego', 'kasar'),
    ('jancok', 'jancok', 'kasar'),
    ('kontol', 'kontol', 'vulgar'),
    ('kntl', 'kntl', 'vulgar'),
    ('vagina', 'vagina', 'vulgar'),
    ('memek', 'memek', 'vulgar'),
    ('pepek', 'pepek', 'vulgar'),
    ('puki', 'puki', 'vulgar'),
    ('pukimak', 'pukimak', 'vulgar'),
    ('jembut', 'jembut', 'vulgar'),
    ('crot', 'crot', 'vulgar'),
    ('ngentot', 'ngentot', 'vulgar'),
    ('entot', 'entot', 'vulgar'),
    ('coli', 'coli', 'vulgar'),
    ('bokep', 'bokep', 'vulgar'),
    ('peler', 'peler', 'vulgar'),
    ('tempik', 'tempik', 'vulgar'),
    ('dasar goblok', 'dasar goblok', 'penghinaan'),
    ('dasar tolol', 'dasar tolol', 'penghinaan'),
    ('dasar bodoh', 'dasar bodoh', 'penghinaan'),
    ('dasar bloon', 'dasar blon', 'penghinaan'),
    ('dasar bajingan', 'dasar bajingan', 'penghinaan'),
    ('dasar keparat', 'dasar keparat', 'penghinaan'),
    ('goblok lo', 'goblok lo', 'penghinaan'),
    ('tolol lo', 'tolol lo', 'penghinaan'),
    ('bajingan lo', 'bajingan lo', 'penghinaan'),
    ('keparat lo', 'keparat lo', 'penghinaan'),
    ('bangsat lo', 'bangsat lo', 'penghinaan'),
    ('puki mak', 'puki mak', 'penghinaan'),
    ('ngentot lu', 'ngentot lu', 'penghinaan');
