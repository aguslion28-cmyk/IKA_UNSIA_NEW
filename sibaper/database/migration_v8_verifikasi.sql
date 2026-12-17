-- Migration SIBAPER V8 untuk database lama.
-- File ini aman dijalankan pada database yang belum memiliki kolom verifikasi.
-- Jika aplikasi sudah berjalan, database.php juga akan membuat kolom yang belum ada secara otomatis.

ALTER TABLE barang_masuk ADD COLUMN status_verifikasi ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU' AFTER petugas_id;
ALTER TABLE barang_masuk ADD COLUMN verifikator_id INT NULL AFTER status_verifikasi;
ALTER TABLE barang_masuk ADD COLUMN verified_at DATETIME NULL AFTER verifikator_id;
ALTER TABLE pengeluaran ADD COLUMN status_verifikasi ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU' AFTER petugas_id;
ALTER TABLE pengeluaran ADD COLUMN verifikator_id INT NULL AFTER status_verifikasi;
ALTER TABLE pengeluaran ADD COLUMN verified_at DATETIME NULL AFTER verifikator_id;
