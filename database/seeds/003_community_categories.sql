-- ==========================================================
-- Seeder: kategori direktori komunitas
-- Idempotent: aman dijalankan berulang.
-- ==========================================================

INSERT INTO community_categories (name, slug, icon, description, status) VALUES
    ('Pendidikan', 'pendidikan', 'graduation-cap', 'Komunitas belajar, literasi, dan pendidikan warga.', 'active'),
    ('Olahraga', 'olahraga', 'trophy', 'Komunitas olahraga dan aktivitas fisik.', 'active'),
    ('Seni dan Budaya', 'seni-dan-budaya', 'palette', 'Komunitas seni, budaya, dan kreativitas.', 'active'),
    ('Sosial', 'sosial', 'heart-handshake', 'Komunitas kepedulian dan kegiatan sosial.', 'active'),
    ('Keagamaan', 'keagamaan', 'moon', 'Komunitas kegiatan keagamaan dan pengajian.', 'active'),
    ('Lingkungan', 'lingkungan', 'leaf', 'Komunitas peduli lingkungan dan kebersihan.', 'active'),
    ('Teknologi', 'teknologi', 'cpu', 'Komunitas teknologi, digital, dan inovasi.', 'active'),
    ('Kewirausahaan', 'kewirausahaan', 'briefcase', 'Komunitas usaha, UMKM, dan wirausaha.', 'active'),
    ('Kepemudaan', 'kepemudaan', 'users', 'Komunitas pemuda dan generasi muda Cilegon.', 'active'),
    ('Komunitas Hobi', 'komunitas-hobi', 'camera', 'Komunitas hobi, minat, dan gaya hidup.', 'active'),
    ('Lainnya', 'lainnya', 'shapes', 'Komunitas lain yang belum masuk kategori di atas.', 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    description = VALUES(description);
