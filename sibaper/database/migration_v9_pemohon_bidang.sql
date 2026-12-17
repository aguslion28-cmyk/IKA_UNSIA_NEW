-- Migration SIBAPER V9: integrasi pemohon dengan master pegawai.
-- Kolom dibuat nullable agar data pengeluaran lama tetap kompatibel.
ALTER TABLE pengeluaran ADD COLUMN pegawai_id INT NULL AFTER tanggal;
ALTER TABLE pengeluaran ADD INDEX idx_pengeluaran_pegawai (pegawai_id);
ALTER TABLE pengeluaran ADD CONSTRAINT fk_pengeluaran_pegawai FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL;

-- Hubungkan data lama berdasarkan NIP/NIK bila tersedia.
UPDATE pengeluaran p
INNER JOIN pegawai pg ON pg.nip_nik IS NOT NULL AND pg.nip_nik <> '' AND pg.nip_nik = p.nip_nik
SET p.pegawai_id = pg.id
WHERE p.pegawai_id IS NULL;
