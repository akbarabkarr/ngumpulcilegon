-- ==========================================================
-- NGUMPULCILEGON — Product Catalog UMKM
-- Tabel umkm_products: produk milik profil UMKM (etalase digital).
-- ==========================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS umkm_products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    umkm_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    photo VARCHAR(255) NULL,
    description TEXT NULL,
    price DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    availability ENUM('available', 'unavailable') NOT NULL DEFAULT 'available',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_umkm_products_umkm (umkm_id),
    KEY idx_umkm_products_category (category_id),
    KEY idx_umkm_products_availability (availability),
    KEY idx_umkm_products_price (price),
    KEY idx_umkm_products_created (created_at),
    CONSTRAINT fk_umkm_products_umkm FOREIGN KEY (umkm_id)
        REFERENCES umkm_profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_umkm_products_category FOREIGN KEY (category_id)
        REFERENCES umkm_categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
