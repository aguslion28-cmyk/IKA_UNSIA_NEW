CREATE DATABASE IF NOT EXISTS db_persediaan_atk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_persediaan_atk;

CREATE TABLE roles(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(50) UNIQUE NOT NULL);
CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY, role_id INT NOT NULL, username VARCHAR(50) UNIQUE NOT NULL,
 password_hash VARCHAR(255) NOT NULL, full_name VARCHAR(120) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(role_id) REFERENCES roles(id)
);
CREATE TABLE kategori(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(80) UNIQUE NOT NULL,keterangan VARCHAR(255));
CREATE TABLE bidang(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(120) UNIQUE NOT NULL,keterangan VARCHAR(255));
CREATE TABLE pegawai(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(120) NOT NULL,nip_nik VARCHAR(50) UNIQUE,jabatan VARCHAR(120),bidang_id INT,FOREIGN KEY(bidang_id) REFERENCES bidang(id) ON DELETE SET NULL);
CREATE TABLE barang(
 id INT AUTO_INCREMENT PRIMARY KEY,kode_barang VARCHAR(40) UNIQUE NOT NULL,nama_barang VARCHAR(150) NOT NULL,kategori_id INT,
 merk_spesifikasi VARCHAR(255),satuan VARCHAR(40) NOT NULL,harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,
 stok_minimum INT NOT NULL DEFAULT 0,lokasi_penyimpanan VARCHAR(120),is_active TINYINT(1) NOT NULL DEFAULT 1,
 keterangan TEXT,stok_saat_ini INT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,INDEX idx_barang_nama(nama_barang),INDEX idx_barang_kategori(kategori_id)
);
CREATE TABLE barang_masuk(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,nomor_transaksi VARCHAR(60) UNIQUE NOT NULL,tanggal_masuk DATE NOT NULL,nomor_dokumen VARCHAR(100),
 sumber_barang VARCHAR(150),kondisi VARCHAR(80),keterangan TEXT,petugas_id INT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 status_verifikasi ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
 verifikator_id INT NULL, verified_at DATETIME NULL,
 FOREIGN KEY(petugas_id) REFERENCES users(id), FOREIGN KEY(verifikator_id) REFERENCES users(id)
);
CREATE TABLE barang_masuk_detail(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,barang_masuk_id BIGINT NOT NULL,barang_id INT NOT NULL,jumlah INT NOT NULL,harga_satuan DECIMAL(18,2) NOT NULL,
 FOREIGN KEY(barang_masuk_id) REFERENCES barang_masuk(id) ON DELETE CASCADE,FOREIGN KEY(barang_id) REFERENCES barang(id),CHECK(jumlah>0)
);
CREATE TABLE pengeluaran(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,nomor_pengeluaran VARCHAR(60) UNIQUE NOT NULL,tanggal DATE NOT NULL,pegawai_id INT NULL,nama_pemohon VARCHAR(120) NOT NULL,nip_nik VARCHAR(50),
 jabatan VARCHAR(120),bidang VARCHAR(120),keperluan TEXT,keterangan TEXT,petugas_id INT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 status_verifikasi ENUM('MENUNGGU','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'MENUNGGU',
 verifikator_id INT NULL, verified_at DATETIME NULL,
 FOREIGN KEY(petugas_id) REFERENCES users(id), FOREIGN KEY(verifikator_id) REFERENCES users(id), FOREIGN KEY(pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL
);
CREATE TABLE pengeluaran_detail(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,pengeluaran_id BIGINT NOT NULL,barang_id INT NOT NULL,jumlah INT NOT NULL,harga_satuan DECIMAL(18,2) NOT NULL,
 FOREIGN KEY(pengeluaran_id) REFERENCES pengeluaran(id) ON DELETE CASCADE,FOREIGN KEY(barang_id) REFERENCES barang(id),CHECK(jumlah>0)
);
CREATE TABLE kartu_stok(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,barang_id INT NOT NULL,tanggal DATETIME NOT NULL,nomor_transaksi VARCHAR(80) NOT NULL,jenis_transaksi ENUM('SALDO AWAL','BARANG MASUK','BARANG KELUAR','KOREKSI STOK','OPNAME') NOT NULL,
 keterangan VARCHAR(255),masuk INT NOT NULL DEFAULT 0,keluar INT NOT NULL DEFAULT 0,saldo INT NOT NULL,harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,nilai_persediaan DECIMAL(18,2) NOT NULL DEFAULT 0,user_id INT,
 FOREIGN KEY(barang_id) REFERENCES barang(id),FOREIGN KEY(user_id) REFERENCES users(id),INDEX idx_kartu_barang_tanggal(barang_id,tanggal)
);
CREATE TABLE stock_opname(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,tanggal DATE NOT NULL,barang_id INT NOT NULL,stok_sistem INT NOT NULL,stok_fisik INT NOT NULL,selisih INT NOT NULL,keterangan TEXT,petugas_id INT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(barang_id) REFERENCES barang(id),FOREIGN KEY(petugas_id) REFERENCES users(id)
);
CREATE TABLE log_aktivitas(
 id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT,aktivitas VARCHAR(255) NOT NULL,tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,ip_address VARCHAR(45),data_sebelum LONGTEXT,data_sesudah LONGTEXT,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,INDEX idx_log_tanggal(tanggal)
);
CREATE TABLE profil_instansi(id INT PRIMARY KEY DEFAULT 1,nama_pemda VARCHAR(200),nama_dinas VARCHAR(200),alamat TEXT,kepala_dinas VARCHAR(150),nip_kepala VARCHAR(50),pengelola VARCHAR(150),nip_pengelola VARCHAR(50));
INSERT INTO roles(name) VALUES ('Administrator'),('Operator/Pengelola Persediaan'),('User/Pegawai');
INSERT INTO kategori(nama) VALUES ('ATK'),('Kertas'),('Tinta/Printer'),('Map'),('Alat Kantor'),('Perlengkapan Komputer'),('Barang lainnya');
INSERT INTO bidang(nama) VALUES ('Sekretariat'),('Bidang Komunikasi Informasi Publik dan Kehumasan'),('Bidang Aplikasi Informatika dan Persandian'),('Bidang Statistik Sektoral');
INSERT INTO profil_instansi VALUES (1,'PEMERINTAH KABUPATEN PENAJAM PASER UTARA','DINAS KOMUNIKASI DAN INFORMATIKA','Kabupaten Penajam Paser Utara','','','Pengelola Persediaan','');
INSERT INTO barang(kode_barang,nama_barang,kategori_id,satuan,harga_satuan,stok_minimum,lokasi_penyimpanan) VALUES
('ATK-001','Kertas A4 80 Gram',(SELECT id FROM kategori WHERE nama='Kertas'),'Rim',65000,10,'Gudang ATK'),
('ATK-002','Pulpen',(SELECT id FROM kategori WHERE nama='ATK'),'Buah',5000,20,'Gudang ATK'),
('ATK-003','Map Folder',(SELECT id FROM kategori WHERE nama='Map'),'Buah',3500,20,'Gudang ATK'),
('ATK-004','Tinta Printer',(SELECT id FROM kategori WHERE nama='Tinta/Printer'),'Botol',150000,5,'Gudang ATK');

