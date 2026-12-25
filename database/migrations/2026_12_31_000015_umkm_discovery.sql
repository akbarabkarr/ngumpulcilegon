-- ==========================================================
-- NGUMPULCILEGON — UMKM Discovery
-- Tabel umkm_categories, umkm_profiles, dan saved_umkm.
-- Modul produk, promosi, dan verifikasi dikembangkan terpisah.
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS umkm_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'store',
    description VARCHAR(255) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_umkm_categories_slug (slug),
    KEY idx_umkm_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO umkm_categories (name, slug, icon, sort_order, status) VALUES
    ('Kuliner', 'kuliner', 'utensils', 1, 'active'),
    ('Fashion', 'fashion', 'shirt', 2, 'active'),
    ('Kerajinan', 'kerajinan', 'hand', 3, 'active'),
    ('Jasa', 'jasa', 'wrench', 4, 'active'),
    ('Produk Rumah Tangga', 'produk-rumah-tangga', 'lamp', 5, 'active'),
    ('Kecantikan', 'kecantikan', 'sparkles', 6, 'active'),
    ('Pertanian dan Perikanan', 'pertanian-dan-perikanan', 'sprout', 7, 'active'),
    ('Digital dan Kreatif', 'digital-dan-kreatif', 'monitor-smartphone', 8, 'active'),
    ('Lainnya', 'lainnya', 'store', 9, 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    sort_order = VALUES(sort_order);

CREATE TABLE IF NOT EXISTS umkm_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    description TEXT NULL,
    address VARCHAR(255) NOT NULL,
    district_id BIGINT UNSIGNED NOT NULL,
    village_id BIGINT UNSIGNED NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    logo VARCHAR(255) NULL,
    gallery TEXT NULL,
    opening_hours VARCHAR(120) NULL,
    contact VARCHAR(150) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    verification_status ENUM('unverified', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'unverified',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    verified_by BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_umkm_profiles_slug (slug),
    KEY idx_umkm_profiles_category (category_id),
    KEY idx_umkm_profiles_district (district_id),
    KEY idx_umkm_profiles_status (status),
    KEY idx_umkm_profiles_verification (verification_status),
    KEY idx_umkm_profiles_coords (latitude, longitude),
    CONSTRAINT fk_umkm_profiles_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_umkm_profiles_category FOREIGN KEY (category_id)
        REFERENCES umkm_categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_umkm_profiles_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE RESTRICT,
    CONSTRAINT fk_umkm_profiles_village FOREIGN KEY (village_id)
        REFERENCES villages (id) ON DELETE SET NULL,
    CONSTRAINT fk_umkm_profiles_verifier FOREIGN KEY (verified_by)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_umkm_profiles_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_umkm (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    umkm_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_saved_umkm_user (user_id, umkm_id),
    KEY idx_saved_umkm_umkm (umkm_id),
    CONSTRAINT fk_saved_umkm_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_umkm_profile FOREIGN KEY (umkm_id)
        REFERENCES umkm_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
