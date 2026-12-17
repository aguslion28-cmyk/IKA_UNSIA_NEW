# SIBAPER V12 - Windows 10/11 dan Android

Versi ini dioptimalkan untuk browser modern di Windows 10/11 dan penggunaan Android melalui Wi-Fi/LAN.

## Windows 10/11
Disarankan Apache 2.4.x, PHP 8.1+ sesuai paket XAMPP, dan MySQL/MariaDB. Chrome, Edge, atau Firefox versi modern menjadi target browser.

Extract `sibaper` ke folder `htdocs`, import `database/schema.sql`, aktifkan Apache dan MySQL/MariaDB, lalu buka `http://localhost/sibaper/`. Jalankan `public/install.php` satu kali untuk membuat akun demo dan setelah selesai hapus/rename installer.

## Android melalui LAN
Android tidak boleh memakai `localhost`, karena itu menunjuk ke HP sendiri. Komputer server dan HP harus berada pada Wi-Fi/LAN yang sama.

Jalankan `OPEN_SIBAPER_LAN.bat` di komputer. Jika IP komputer misalnya `192.168.1.10`, buka di Android:
`http://192.168.1.10/sibaper/`

Jika gagal, izinkan Apache/httpd.exe pada Windows Defender Firewall untuk jaringan Private dan pastikan Apache mendengarkan port 80.

## PWA
Browser Android yang mendukung instalasi dapat memasang SIBAPER sebagai aplikasi dari menu browser atau tombol `Pasang` yang muncul saat browser memenuhi syarat instalasi.

Service worker hanya menyimpan aset statis (CSS/JS/icon). Halaman transaksi, laporan, dan data login tidak disimpan sebagai cache offline.

## Keamanan
Gunakan hanya pada jaringan internal/VPN kecuali server sudah diamankan dengan HTTPS, autentikasi, firewall, dan hardening yang memadai. Jangan meneruskan port Apache ke internet publik tanpa konfigurasi keamanan yang sesuai.

## Akun demo
Administrator: `admin` / `Admin@12345`
Operator: `operator` / `Operator@12345`
User: `pegawai` / `Pegawai@12345`

Segera ganti password demo setelah instalasi.
