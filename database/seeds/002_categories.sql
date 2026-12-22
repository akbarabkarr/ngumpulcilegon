-- ==========================================================
-- Seeder: kategori event awal
-- Idempotent: aman dijalankan berulang.
-- ==========================================================

INSERT INTO categories (name, slug, icon, status) VALUES
    ('Musik & Hiburan', 'musik-hiburan', 'music', 'active'),
    ('Olahraga', 'olahraga', 'trophy', 'active'),
    ('Pendidikan', 'pendidikan', 'graduation-cap', 'active'),
    ('Komunitas', 'komunitas', 'users', 'active'),
    ('Kuliner', 'kuliner', 'utensils', 'active'),
    ('Bisnis & UMKM', 'bisnis-umkm', 'store', 'active'),
    ('Sosial', 'sosial', 'heart-handshake', 'active'),
    ('Seni & Budaya', 'seni-budaya', 'palette', 'active'),
    ('Keagamaan', 'keagamaan', 'moon', 'active'),
    ('Lainnya', 'lainnya', 'shapes', 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon);
