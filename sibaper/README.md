# Sistem Informasi Persediaan ATK - Legacy XAMPP 3.2.3

Versi ini disiapkan agar dapat dijalankan pada XAMPP lama dengan PHP 5.6.x. XAMPP Control Panel 3.2.3 adalah versi panel; versi PHP harus dicek melalui `php -v` atau `http://localhost/info.php`.

## Persyaratan
- XAMPP Control Panel 3.2.3 dengan PHP 5.6.x (target kompatibilitas)
- Apache aktif
- MySQL/MariaDB aktif
- PDO MySQL aktif
- OpenSSL aktif untuk token CSRF fallback

## Instalasi
1. Extract folder `sibaper` ke `C:\xampp\htdocs\`.
2. Import `database/schema.sql` melalui phpMyAdmin.
3. Sesuaikan `config/config.php` bila nama database/user/password berbeda.
4. Buka `http://localhost/sibaper/install.php`.
5. Setelah user demo dibuat, hapus/rename `public/install.php`.

## Akun demo
- Administrator: `admin` / `Admin@12345`
- Operator: `operator` / `Operator@12345`
- User: `pegawai` / `Pegawai@12345`

## Update V8 - Verifikasi dan Hak Akses
- Barang Masuk dan Pengambilan ATK memiliki tombol Edit dan Hapus dengan penyesuaian stok otomatis.
- Verifikasi transaksi hanya dapat dilakukan oleh akun Administrator.
- Akun User/Pegawai dapat mencetak Bukti Pengambilan ATK.
- Menu Master Data dan Laporan disembunyikan untuk User/Pegawai.
- Menu Pengaturan untuk User/Pegawai tidak menampilkan menu administrasi; hanya Keluar.
- Untuk database yang sudah ada, jalankan `database/migration_v8_verifikasi.sql` sekali melalui phpMyAdmin.


## Update V8.1 - Responsive Fullscreen & Manajemen User
- Tampilan utama dioptimalkan menggunakan layout responsif full-width untuk desktop, tablet, dan mobile.
- Sidebar menjadi menu geser pada perangkat kecil dan menutup otomatis saat area di luar menu diklik.
- Tabel menggunakan scroll horizontal pada layar kecil agar data tetap terbaca.
- Halaman Manajemen User khusus Administrator memiliki tombol **Edit** dan **Hapus**.
- Edit user mendukung perubahan username, nama, role, password baru, dan status aktif/nonaktif.
- Penghapusan user dibatasi untuk menjaga riwayat transaksi/audit; user yang sudah direferensikan tidak dihapus dan dapat dinonaktifkan.
- Administrator tidak dapat menghapus akun administrator yang sedang digunakan.

## Catatan kompatibilitas
- `strict_types`, nullable/union/return type PHP 7/8, `never`, null coalescing, arrow function, dan array unpacking PHP 7.4+ telah dihapus dari source aplikasi.
- Token CSRF menggunakan `random_bytes()` bila tersedia dan fallback `openssl_random_pseudo_bytes()` pada PHP lama.
- Konfigurasi cookie session menggunakan format parameter lama yang kompatibel dengan PHP 5.6.
- `password_hash()`/`password_verify()` tetap digunakan untuk password.

## URL
`http://localhost/sibaper/`

## Keamanan akses direktori (FIX3)

- Directory listing pada root aplikasi dinonaktifkan.
- Akses root diarahkan ke folder `public/`.
- Folder internal `app/`, `config/`, `database/`, dan `views/` tidak dapat dibuka langsung melalui browser.
- Setelah instalasi user selesai, hapus atau rename `public/install.php`.

## Update V8.3 - Kompatibilitas Windows
- Ditargetkan untuk penggunaan pada Windows 7 SP1, Windows 8.1, Windows 10, Windows 11, dan Windows Server yang sesuai dengan runtime XAMPP/PHP.
- Akun Windows Administrator maupun Standard User dapat menggunakan aplikasi setelah Apache/MySQL aktif.
- Ditambahkan `START_SIBAPER.bat` untuk membuka XAMPP Control Panel dan SIBAPER.
- Ditambahkan `OPEN_SIBAPER.bat` untuk membuka SIBAPER langsung di browser.
- `BASE_URL` sekarang mengikuti lokasi aplikasi secara otomatis sehingga instalasi pada drive/folder berbeda lebih fleksibel.
- Role aplikasi tetap terpisah dari akun Windows: Administrator, Operator, dan User/Pegawai memiliki hak akses sesuai sistem SIBAPER.


## V18 Multi OPD
Lihat `UPDATE_V18_MULTI_OPD.md` untuk fitur Super Admin, login OPD, database terpisah per OPD, dan prosedur migrasi aman.


## Update V21 — Akun Pegawai dan Privasi Transaksi
- Login akun pegawai menggunakan NIP yang harus terdaftar pada tabel `pegawai` di database OPD yang dipilih.
- Pada login pertama, sistem membuat akun `User/Pegawai` secara otomatis dengan password awal sama dengan NIP. Setelah masuk, gunakan pengaturan administrator untuk mengganti password jika fitur pengelolaan password tersedia.
- Akun `User/Pegawai` hanya dapat membuka dashboard pribadi, halaman pengambilan, bukti transaksi miliknya, dan logout. Akses ke halaman administrasi diblokir di sisi server.
- Daftar pengambilan, edit, dan cetak bukti dibatasi pada `pegawai_id` milik sesi login.
- Notifikasi dashboard menampilkan log aktivitas dari akun yang sedang masuk, bukan status transaksi semua pengguna.
- Pastikan NIP pada Data Pegawai unik dan terisi. Password awal yang sama dengan NIP bersifat sementara dan mudah ditebak; sebaiknya segera diganti melalui mekanisme reset password administrator.
