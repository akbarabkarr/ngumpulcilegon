-- ==========================================================
-- NGUMPULCILEGON — Riwayat pencarian pengguna (Global Search)
-- Satu baris unik per pengguna dan kata kunci.
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS search_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    keyword VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_search_histories_user_keyword (user_id, keyword),
    KEY idx_search_histories_user_updated (user_id, updated_at),
    CONSTRAINT fk_search_histories_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
