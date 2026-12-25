-- ==========================================================
-- NGUMPULCILEGON — Cilegon Places (direktori tempat)
-- Menambah kategori tempat dan melengkapi tabel places yang
-- sudah ada (tanpa tabel duplikat).
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS place_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'map-pin',
    description VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_place_categories_slug (slug),
    KEY idx_place_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE places
    ADD COLUMN slug VARCHAR(180) NULL AFTER name,
    ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER slug,
    ADD COLUMN description TEXT NULL AFTER address,
    ADD COLUMN photo VARCHAR(255) NULL AFTER description,
    ADD COLUMN gallery TEXT NULL AFTER photo,
    ADD COLUMN facilities VARCHAR(500) NULL AFTER gallery,
    ADD COLUMN opening_hours VARCHAR(255) NULL AFTER facilities,
    ADD COLUMN contact VARCHAR(150) NULL AFTER opening_hours,
    ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER contact,
    ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured,
    ADD COLUMN verified_at DATETIME NULL AFTER is_verified,
    ADD COLUMN verified_by BIGINT UNSIGNED NULL AFTER verified_at,
    ADD COLUMN created_by BIGINT UNSIGNED NULL AFTER verified_by,
    ADD UNIQUE KEY uq_places_slug (slug),
    ADD KEY idx_places_category (category_id),
    ADD CONSTRAINT fk_places_category FOREIGN KEY (category_id)
        REFERENCES place_categories (id) ON DELETE SET NULL;

INSERT INTO place_categories (name, slug, icon, sort_order, status) VALUES
    ('Taman dan Ruang Publik', 'taman-dan-ruang-publik', 'tree-pine', 1, 'active'),
    ('Gedung Serbaguna', 'gedung-serbaguna', 'building-2', 2, 'active'),
    ('Lapangan Olahraga', 'lapangan-olahraga', 'trophy', 3, 'active'),
    ('Tempat Pendidikan', 'tempat-pendidikan', 'graduation-cap', 4, 'active'),
    ('Tempat Ibadah', 'tempat-ibadah', 'landmark', 5, 'active'),
    ('Pusat Kuliner', 'pusat-kuliner', 'utensils', 6, 'active'),
    ('Ruang Kreatif', 'ruang-kreatif', 'palette', 7, 'active'),
    ('Tempat Komunitas', 'tempat-komunitas', 'users-round', 8, 'active'),
    ('Fasilitas Umum', 'fasilitas-umum', 'building', 9, 'active'),
    ('Lainnya', 'lainnya', 'map-pin', 10, 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order);
