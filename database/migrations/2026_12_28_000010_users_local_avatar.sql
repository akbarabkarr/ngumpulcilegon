-- ==========================================================
-- NGUMPULCILEGON — Foto Profil Internal Terpisah dari Google
-- Menambah kolom local_avatar untuk menyimpan referensi foto
-- profil internal NGUMPULCILEGON. Kolom avatar tetap dipakai
-- sebagai referensi foto profil Google (hanya tampilan).
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE users ADD COLUMN local_avatar VARCHAR(255) NULL AFTER avatar;

UPDATE users
SET local_avatar = avatar,
    avatar = NULL
WHERE avatar LIKE '/uploads/avatars/%';
