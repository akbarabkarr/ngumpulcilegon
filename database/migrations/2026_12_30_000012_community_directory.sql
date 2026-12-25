-- Direktori Komunitas Kota Cilegon.
-- Keanggotaan komunitas memakai status dan peran tingkat komunitas;
-- role database pengguna tetap hanya user/admin.

CREATE TABLE IF NOT EXISTS community_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'users',
    description VARCHAR(255) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_community_categories_slug (slug),
    KEY idx_community_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS communities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manager_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    district_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(160) NOT NULL,
    short_description VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    founded_year SMALLINT UNSIGNED NULL,
    activity_location VARCHAR(255) NULL,
    contact VARCHAR(150) NOT NULL,
    social_media JSON NULL,
    membership_info TEXT NULL,
    logo VARCHAR(255) NULL,
    cover VARCHAR(255) NULL,
    verification_status ENUM('unverified', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'unverified',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    discussion_enabled TINYINT(1) NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_communities_slug (slug),
    KEY idx_communities_manager (manager_id),
    KEY idx_communities_category (category_id),
    KEY idx_communities_district (district_id),
    KEY idx_communities_status (status),
    KEY idx_communities_verification (verification_status),
    KEY idx_communities_featured (is_featured),
    CONSTRAINT fk_communities_manager FOREIGN KEY (manager_id)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_communities_category FOREIGN KEY (category_id)
        REFERENCES community_categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_communities_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_members (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    community_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role ENUM('manager', 'member') NOT NULL DEFAULT 'member',
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    message VARCHAR(300) NULL,
    review_note VARCHAR(500) NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    joined_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_community_members_community_user (community_id, user_id),
    KEY idx_community_members_user_status (user_id, status),
    KEY idx_community_members_community_status (community_id, status),
    CONSTRAINT fk_community_members_community FOREIGN KEY (community_id)
        REFERENCES communities (id) ON DELETE CASCADE,
    CONSTRAINT fk_community_members_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_community_members_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_verifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    community_id BIGINT UNSIGNED NOT NULL,
    submitted_by BIGINT UNSIGNED NOT NULL,
    applicant_name VARCHAR(150) NOT NULL,
    identity_number VARCHAR(50) NOT NULL,
    contact VARCHAR(150) NOT NULL,
    management_info TEXT NOT NULL,
    activity_summary TEXT NOT NULL,
    evidence_path VARCHAR(255) NOT NULL,
    document_path VARCHAR(255) NULL,
    submitted_data TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    review_note TEXT NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_community_verifications_community_status (community_id, status),
    KEY idx_community_verifications_status (status),
    CONSTRAINT fk_community_verifications_community FOREIGN KEY (community_id)
        REFERENCES communities (id) ON DELETE CASCADE,
    CONSTRAINT fk_community_verifications_submitter FOREIGN KEY (submitted_by)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_community_verifications_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_announcements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    community_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_community_announcements_community (community_id, is_pinned, created_at),
    CONSTRAINT fk_community_announcements_community FOREIGN KEY (community_id)
        REFERENCES communities (id) ON DELETE CASCADE,
    CONSTRAINT fk_community_announcements_author FOREIGN KEY (author_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur ruang diskusi disiapkan untuk tahap chat berikutnya (belum dipakai UI chat).
CREATE TABLE IF NOT EXISTS community_discussion_channels (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    community_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    status ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_community_channels_community_slug (community_id, slug),
    CONSTRAINT fk_community_channels_community FOREIGN KEY (community_id)
        REFERENCES communities (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE events
    ADD COLUMN community_id BIGINT UNSIGNED NULL AFTER place_id,
    ADD KEY idx_events_community (community_id),
    ADD CONSTRAINT fk_events_community FOREIGN KEY (community_id)
        REFERENCES communities (id) ON DELETE SET NULL;
