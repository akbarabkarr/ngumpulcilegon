-- ==========================================================
-- NGUMPULCILEGON — UMKM Registration & Moderation (Phase 2)
-- Memperluas umkm_profiles untuk pendaftaran mandiri dan menambah
-- riwayat pengajuan/moderasi pada umkm_verifications.
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE umkm_profiles
    MODIFY COLUMN verification_status ENUM('draft', 'pending', 'under_review', 'needs_revision', 'approved', 'rejected', 'unverified') NOT NULL DEFAULT 'unverified',
    ADD COLUMN owner_name VARCHAR(150) NULL AFTER contact,
    ADD COLUMN whatsapp VARCHAR(30) NULL AFTER owner_name,
    ADD COLUMN supporting_evidence VARCHAR(255) NULL AFTER gallery,
    ADD COLUMN submitted_at DATETIME NULL AFTER supporting_evidence,
    ADD COLUMN reviewed_at DATETIME NULL AFTER submitted_at;

CREATE TABLE IF NOT EXISTS umkm_verifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    umkm_id BIGINT UNSIGNED NOT NULL,
    submitted_by BIGINT UNSIGNED NOT NULL,
    status ENUM('draft', 'pending', 'under_review', 'needs_revision', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    submitted_data MEDIUMTEXT NULL,
    review_note TEXT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    submitted_at DATETIME NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_umkm_verifications_umkm (umkm_id, status),
    KEY idx_umkm_verifications_status (status),
    KEY idx_umkm_verifications_submitter (submitted_by),
    CONSTRAINT fk_umkm_verifications_umkm FOREIGN KEY (umkm_id)
        REFERENCES umkm_profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_umkm_verifications_submitter FOREIGN KEY (submitted_by)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_umkm_verifications_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
