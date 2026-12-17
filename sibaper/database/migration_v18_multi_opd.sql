-- SIBAPER V18 - Multi OPD
-- Migrasi aman: data lama tidak dihapus/dipindahkan.
-- Aplikasi akan menjalankan pemeriksaan ini otomatis melalui config/database.php.
CREATE TABLE IF NOT EXISTS opds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_opd VARCHAR(40) NOT NULL UNIQUE,
    nama_opd VARCHAR(200) NOT NULL,
    database_name VARCHAR(100) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO opds(kode_opd,nama_opd,database_name,is_active)
SELECT 'DISKOMINFO-PPU',
       'Dinas Komunikasi dan Informatika Kabupaten Penajam Paser Utara',
       'db_persediaan_atk',1
WHERE NOT EXISTS (SELECT 1 FROM opds WHERE database_name='db_persediaan_atk');

INSERT INTO roles(name)
SELECT 'Super Admin'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name='Super Admin');

-- Akun Super Admin awal dibuat otomatis oleh aplikasi:
-- username: superadmin
-- password awal: SuperAdmin@12345
-- WAJIB diganti setelah login.
