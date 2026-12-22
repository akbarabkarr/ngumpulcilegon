-- ==========================================================
-- Seeder: 43 kelurahan Kota Cilegon
-- Idempotent: aman dijalankan berulang.
-- Sumber batas & nama: GADM 4.1 level 4; nama tampilan mengikuti
-- daftar resmi Kemendagri (Permendagri 72/2019).
-- ==========================================================

INSERT INTO villages (name, slug, gid, district_id) VALUES
    ('Bulakan', 'bulakan', 'IDN.4.1.1.1_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Cibeber', 'cibeber', 'IDN.4.1.1.2_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Cikerai', 'cikerai', 'IDN.4.1.1.3_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Kalitimbang', 'kalitimbang', 'IDN.4.1.1.4_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Karangasem', 'karangasem', 'IDN.4.1.1.5_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Kedaleman', 'kedaleman', 'IDN.4.1.1.6_1', (SELECT id FROM districts WHERE slug = 'cibeber')),
    ('Bagendung', 'bagendung', 'IDN.4.1.2.1_1', (SELECT id FROM districts WHERE slug = 'cilegon')),
    ('Bendungan', 'bendungan', 'IDN.4.1.2.2_1', (SELECT id FROM districts WHERE slug = 'cilegon')),
    ('Ciwaduk', 'ciwaduk', 'IDN.4.1.2.3_1', (SELECT id FROM districts WHERE slug = 'cilegon')),
    ('Ciwedus', 'ciwedus', 'IDN.4.1.2.4_1', (SELECT id FROM districts WHERE slug = 'cilegon')),
    ('Ketileng', 'ketileng', 'IDN.4.1.2.5_1', (SELECT id FROM districts WHERE slug = 'cilegon')),
    ('Citangkil', 'citangkil', 'IDN.4.1.3.1_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Deringo', 'deringo', 'IDN.4.1.3.2_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Kebonsari', 'kebonsari', 'IDN.4.1.3.3_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Lebakdenok', 'lebakdenok', 'IDN.4.1.3.4_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Samangraya', 'samangraya', 'IDN.4.1.3.5_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Tamanbaru', 'tamanbaru', 'IDN.4.1.3.6_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Warnasari', 'warnasari', 'IDN.4.1.3.7_1', (SELECT id FROM districts WHERE slug = 'citangkil')),
    ('Banjarnegara', 'banjarnegara', 'IDN.4.1.4.1_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Gunungsugih', 'gunungsugih', 'IDN.4.1.4.2_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Kepuh', 'kepuh', 'IDN.4.1.4.3_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Kubangsari', 'kubangsari', 'IDN.4.1.4.4_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Randakari', 'randakari', 'IDN.4.1.4.5_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Tegalratu', 'tegalratu', 'IDN.4.1.4.6_1', (SELECT id FROM districts WHERE slug = 'ciwandan')),
    ('Gerem', 'gerem', 'IDN.4.1.5.1_1', (SELECT id FROM districts WHERE slug = 'grogol')),
    ('Gerogol', 'gerogol', 'IDN.4.1.5.2_1', (SELECT id FROM districts WHERE slug = 'grogol')),
    ('Kotasari', 'kotasari', 'IDN.4.1.5.3_1', (SELECT id FROM districts WHERE slug = 'grogol')),
    ('Rawa Arum', 'rawa-arum', 'IDN.4.1.5.4_1', (SELECT id FROM districts WHERE slug = 'grogol')),
    ('Gedong Dalem', 'gedong-dalem', 'IDN.4.1.6.1_1', (SELECT id FROM districts WHERE slug = 'jombang')),
    ('Jombang Wetan', 'jombang-wetan', 'IDN.4.1.6.2_1', (SELECT id FROM districts WHERE slug = 'jombang')),
    ('Masigit', 'masigit', 'IDN.4.1.6.3_1', (SELECT id FROM districts WHERE slug = 'jombang')),
    ('Panggung Rawi', 'panggung-rawi', 'IDN.4.1.6.4_1', (SELECT id FROM districts WHERE slug = 'jombang')),
    ('Sukmajaya', 'sukmajaya', 'IDN.4.1.6.5_1', (SELECT id FROM districts WHERE slug = 'jombang')),
    ('Lebak Gede', 'lebak-gede', 'IDN.4.1.7.1_1', (SELECT id FROM districts WHERE slug = 'pulomerak')),
    ('Mekarsari', 'mekarsari', 'IDN.4.1.7.2_1', (SELECT id FROM districts WHERE slug = 'pulomerak')),
    ('Suralaya', 'suralaya', 'IDN.4.1.7.3_1', (SELECT id FROM districts WHERE slug = 'pulomerak')),
    ('Tamansari', 'tamansari', 'IDN.4.1.7.4_1', (SELECT id FROM districts WHERE slug = 'pulomerak')),
    ('Kebondalem', 'kebondalem', 'IDN.4.1.8.1_1', (SELECT id FROM districts WHERE slug = 'purwakarta')),
    ('Kotabumi', 'kotabumi', 'IDN.4.1.8.2_1', (SELECT id FROM districts WHERE slug = 'purwakarta')),
    ('Pabean', 'pabean', 'IDN.4.1.8.3_1', (SELECT id FROM districts WHERE slug = 'purwakarta')),
    ('Purwakarta', 'purwakarta', 'IDN.4.1.8.4_1', (SELECT id FROM districts WHERE slug = 'purwakarta')),
    ('Ramanuju', 'ramanuju', 'IDN.4.1.8.5_1', (SELECT id FROM districts WHERE slug = 'purwakarta')),
    ('Tegalbunder', 'tegalbunder', 'IDN.4.1.8.6_1', (SELECT id FROM districts WHERE slug = 'purwakarta'))
ON DUPLICATE KEY UPDATE name = VALUES(name), gid = VALUES(gid), district_id = VALUES(district_id);
