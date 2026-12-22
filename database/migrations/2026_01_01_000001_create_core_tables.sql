-- ==========================================================
-- NGUMPULCILEGON — Skema inti (Tahap 1)
-- MySQL 5.7+ / 8.0+, InnoDB, utf8mb4
-- Waktu disimpan dalam UTC.
-- ==========================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------
-- districts: delapan kecamatan Kota Cilegon
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS districts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_districts_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- categories: kategori event yang dikelola admin
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'shapes',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- users: akun Google OAuth. Role hanya user/admin.
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    google_id VARCHAR(64) NOT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    avatar VARCHAR(255) NULL,
    district_id BIGINT UNSIGNED NULL,
    bio TEXT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status ENUM('active', 'suspended', 'disabled') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_google_id (google_id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_status (status),
    KEY idx_users_district (district_id),
    CONSTRAINT fk_users_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- places: tempat terdaftar yang dapat dipilih untuk event
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS places (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    district_id BIGINT UNSIGNED NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_places_district (district_id),
    KEY idx_places_status (status),
    KEY idx_places_coords (latitude, longitude),
    CONSTRAINT fk_places_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- events: event di wilayah Kota Cilegon
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    place_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(190) NOT NULL,
    description TEXT NOT NULL,
    poster VARCHAR(255) NULL,
    location_name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    district_id BIGINT UNSIGNED NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    start_at DATETIME NOT NULL,
    end_at DATETIME NOT NULL,
    price_type ENUM('free', 'paid') NOT NULL DEFAULT 'free',
    price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    quota INT UNSIGNED NULL,
    registration_status ENUM('open', 'full', 'closed') NOT NULL DEFAULT 'open',
    event_status ENUM('draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed')
        NOT NULL DEFAULT 'draft',
    registration_deadline DATETIME NULL,
    contact VARCHAR(150) NULL,
    participant_terms TEXT NULL,
    additional_info TEXT NULL,
    rejection_reason TEXT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_events_slug (slug),
    KEY idx_events_discovery (event_status, registration_status, start_at),
    KEY idx_events_owner (user_id),
    KEY idx_events_category (category_id),
    KEY idx_events_district (district_id),
    KEY idx_events_place (place_id),
    KEY idx_events_coords (latitude, longitude),
    KEY idx_events_start (start_at),
    FULLTEXT KEY ft_events_search (title, description, location_name),
    CONSTRAINT fk_events_owner FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_events_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_place FOREIGN KEY (place_id)
        REFERENCES places (id) ON DELETE SET NULL,
    CONSTRAINT fk_events_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_approved_by FOREIGN KEY (approved_by)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_events_quota CHECK (quota IS NULL OR quota >= 1),
    CONSTRAINT chk_events_price CHECK (price >= 0),
    CONSTRAINT chk_events_time CHECK (end_at > start_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- registrations: peserta event (Gue Ikut)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS registrations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    status ENUM('registered', 'checked_in', 'cancelled') NOT NULL DEFAULT 'registered',
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    checked_in_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_registrations_event_user (event_id, user_id),
    KEY idx_registrations_user_status (user_id, status),
    KEY idx_registrations_event_status (event_id, status),
    CONSTRAINT fk_registrations_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE,
    CONSTRAINT fk_registrations_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- event_passes: token QR Event Pass (disimpan sebagai hash)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS event_passes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    registration_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_event_passes_registration (registration_id),
    UNIQUE KEY uq_event_passes_token (token_hash),
    CONSTRAINT fk_event_passes_registration FOREIGN KEY (registration_id)
        REFERENCES registrations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- saved_events: bookmark event
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS saved_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_saved_events_user_event (user_id, event_id),
    KEY idx_saved_events_event (event_id),
    CONSTRAINT fk_saved_events_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_events_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- event_feedbacks: Like event (tanpa dislike/rating/ulasan)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS event_feedbacks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_event_feedbacks_event_user (event_id, user_id),
    KEY idx_event_feedbacks_user (user_id),
    CONSTRAINT fk_event_feedbacks_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE CASCADE,
    CONSTRAINT fk_event_feedbacks_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- notifications: notifikasi in-app
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(60) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    related_id BIGINT UNSIGNED NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- organizer_profiles: status penyelenggara (bukan role database)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS organizer_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    organization_name VARCHAR(150) NOT NULL,
    organization_type VARCHAR(80) NULL,
    description TEXT NULL,
    contact VARCHAR(150) NULL,
    district_id BIGINT UNSIGNED NULL,
    verification_status ENUM('unverified', 'pending', 'approved', 'rejected')
        NOT NULL DEFAULT 'unverified',
    reputation_status ENUM('new', 'good') NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organizer_profiles_user (user_id),
    KEY idx_organizer_profiles_verification (verification_status),
    CONSTRAINT fk_organizer_profiles_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_organizer_profiles_district FOREIGN KEY (district_id)
        REFERENCES districts (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- organizer_verifications: pengajuan verifikasi penyelenggara
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS organizer_verifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizer_profile_id BIGINT UNSIGNED NOT NULL,
    submitted_data JSON NULL,
    evidence_path VARCHAR(255) NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    review_note TEXT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_organizer_verifications_profile (organizer_profile_id, status),
    KEY idx_organizer_verifications_status (status),
    CONSTRAINT fk_organizer_verifications_profile FOREIGN KEY (organizer_profile_id)
        REFERENCES organizer_profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_organizer_verifications_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- organizer_violations: pelanggaran yang dikonfirmasi admin
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS organizer_violations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizer_profile_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NULL,
    violation_type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    evidence_path VARCHAR(255) NULL,
    action_taken VARCHAR(150) NULL,
    confirmed_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_organizer_violations_profile (organizer_profile_id),
    KEY idx_organizer_violations_event (event_id),
    CONSTRAINT fk_organizer_violations_profile FOREIGN KEY (organizer_profile_id)
        REFERENCES organizer_profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_organizer_violations_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE SET NULL,
    CONSTRAINT fk_organizer_violations_confirmer FOREIGN KEY (confirmed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- event_reports: laporan pengguna
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS event_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reporter_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NULL,
    reported_user_id BIGINT UNSIGNED NULL,
    report_type VARCHAR(60) NOT NULL,
    description TEXT NOT NULL,
    evidence_path VARCHAR(255) NULL,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    reviewed_by BIGINT UNSIGNED NULL,
    admin_note TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_event_reports_status (status, created_at),
    KEY idx_event_reports_reporter (reporter_id),
    KEY idx_event_reports_event (event_id),
    KEY idx_event_reports_reported_user (reported_user_id),
    CONSTRAINT fk_event_reports_reporter FOREIGN KEY (reporter_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_event_reports_event FOREIGN KEY (event_id)
        REFERENCES events (id) ON DELETE SET NULL,
    CONSTRAINT fk_event_reports_reported_user FOREIGN KEY (reported_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_event_reports_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- admin_activity_logs: audit trail tindakan admin
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(80) NOT NULL,
    target_type VARCHAR(60) NULL,
    target_id BIGINT UNSIGNED NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_activity_logs_admin (admin_id, created_at),
    KEY idx_admin_activity_logs_target (target_type, target_id),
    CONSTRAINT fk_admin_activity_logs_admin FOREIGN KEY (admin_id)
        REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
