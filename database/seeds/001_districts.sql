-- ==========================================================
-- Seeder: delapan kecamatan Kota Cilegon
-- Idempotent: aman dijalankan berulang.
-- ==========================================================

INSERT INTO districts (name, slug) VALUES
    ('Cilegon', 'cilegon'),
    ('Ciwandan', 'ciwandan'),
    ('Citangkil', 'citangkil'),
    ('Pulomerak', 'pulomerak'),
    ('Cibeber', 'cibeber'),
    ('Jombang', 'jombang'),
    ('Grogol', 'grogol'),
    ('Purwakarta', 'purwakarta')
ON DUPLICATE KEY UPDATE name = VALUES(name);
