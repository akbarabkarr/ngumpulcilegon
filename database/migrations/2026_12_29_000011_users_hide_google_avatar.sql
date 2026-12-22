-- ==========================================================
-- NGUMPULCILEGON — Preferensi Sembunyikan Foto Google
-- Menyimpan pilihan pengguna yang menghapus foto profil
-- sehingga foto Google tidak tampil otomatis lagi. Hanya
-- memengaruhi tampilan di NGUMPULCILEGON, bukan akun Google.
-- ==========================================================

SET NAMES utf8mb4;

ALTER TABLE users ADD COLUMN hide_google_avatar TINYINT(1) NOT NULL DEFAULT 0 AFTER local_avatar;
