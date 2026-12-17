# SIBAPER V8.3 - Kompatibilitas Windows

## Target penggunaan
SIBAPER adalah aplikasi web PHP/MySQL sehingga dapat digunakan dari akun Windows Administrator maupun Standard User selama akun tersebut memiliki izin untuk menjalankan browser dan mengakses server lokal yang sudah dijalankan.

### Versi Windows yang ditargetkan
- Windows 7 SP1
- Windows 8.1
- Windows 10
- Windows 11
- Windows Server yang mendukung XAMPP/Apache/PHP yang digunakan

> Kompatibilitas aktual juga bergantung pada versi PHP, Apache/MariaDB, dan browser. Internet Explorer lama tidak menjadi target browser utama.

### Browser yang disarankan
- Google Chrome
- Microsoft Edge
- Mozilla Firefox

Gunakan browser versi yang masih didukung oleh sistem operasi. SIBAPER tidak memerlukan hak Administrator Windows untuk penggunaan harian setelah Apache/MySQL sudah dijalankan sebagai service atau oleh administrator komputer.

## Instalasi XAMPP
1. Pasang XAMPP pada `C:\xampp` atau lokasi lain.
2. Letakkan folder `sibaper` di `<folder-xampp>\htdocs\sibaper`.
3. Aktifkan Apache dan MySQL/MariaDB.
4. Buka `http://localhost/sibaper/`.
5. File `START_SIBAPER.bat` dapat digunakan untuk membuka XAMPP Control Panel dan halaman SIBAPER.
6. File `OPEN_SIBAPER.bat` hanya membuka halaman SIBAPER tanpa menjalankan XAMPP.

## Fleksibilitas lokasi instalasi
Konfigurasi V8.3 tidak lagi mengunci `BASE_URL` ke `/sibaper`. URL dasar mengikuti lokasi aplikasi yang sedang dibuka. Ini membantu instalasi pada drive `C:`, `D:`, dan folder aplikasi yang berbeda, selama struktur Apache tetap benar.

## Hak akses pengguna Windows
Hak akses Windows berbeda dengan role di dalam SIBAPER.

Role SIBAPER:
- **Administrator**: administrasi sistem, user, master data, transaksi, laporan, dan log sesuai hak akses aplikasi.
- **Operator**: operasional pengelolaan data/transaksi sesuai hak akses aplikasi.
- **User/Pegawai**: pengajuan/pengambilan ATK dan fitur yang memang disediakan untuk pengguna.

Akun Windows Standard User tetap dapat memakai SIBAPER melalui browser jika server lokal sudah aktif. Tidak diperlukan perubahan hak akses folder aplikasi untuk operasi normal.

## Catatan
PHP 5.6 merupakan runtime lama. Untuk Windows modern, gunakan XAMPP/PHP yang memang kompatibel dengan aplikasi ini. Jangan meng-upgrade PHP secara langsung tanpa pengujian karena source aplikasi V8.3 mempertahankan kompatibilitas PHP 5.6.
