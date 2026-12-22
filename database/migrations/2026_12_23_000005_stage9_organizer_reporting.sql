-- Tahap 9: keterkaitan pelanggaran terkonfirmasi dengan laporan asal.
-- Laporan pengguna tidak otomatis menjadi pelanggaran; baris organizer_violations
-- hanya dibuat melalui tindakan admin.

ALTER TABLE organizer_violations
    ADD COLUMN report_id BIGINT UNSIGNED NULL AFTER event_id,
    ADD KEY idx_organizer_violations_report (report_id),
    ADD CONSTRAINT fk_organizer_violations_report FOREIGN KEY (report_id)
        REFERENCES event_reports (id) ON DELETE SET NULL;
