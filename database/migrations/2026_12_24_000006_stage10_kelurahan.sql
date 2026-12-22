-- ==========================================================
-- NGUMPULCILEGON - Revisi Peta: Wilayah Kelurahan
-- Menambah referensi kelurahan dan menyimpan kelurahan pada
-- lokasi event serta tempat terdaftar.
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS villages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    district_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(150) NOT NULL,
    gid VARCHAR(100) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_villages_slug (slug),
    KEY idx_villages_district (district_id),
    KEY idx_villages_name (name),
    CONSTRAINT fk_villages_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE events
    ADD COLUMN village_id BIGINT UNSIGNED NULL AFTER district_id,
    ADD KEY idx_events_village (village_id),
    ADD CONSTRAINT fk_events_village FOREIGN KEY (village_id)
        REFERENCES villages (id) ON DELETE SET NULL;

ALTER TABLE places
    ADD COLUMN village_id BIGINT UNSIGNED NULL AFTER district_id,
    ADD KEY idx_places_village (village_id),
    ADD CONSTRAINT fk_places_village FOREIGN KEY (village_id)
        REFERENCES villages (id) ON DELETE SET NULL;
