# SECURITY FIX3

Perubahan keamanan:

1. Directory listing (`Index of /sibaper`) dinonaktifkan melalui `.htaccess` root dengan `Options -Indexes`.
2. Akses ke URL root diarahkan ke `/public/`.
3. Folder internal `app/`, `config/`, `database/`, dan `views/` ditolak dari akses HTTP langsung.
4. File dokumentasi/konfigurasi `*.md`, `*.txt`, dan `*.json` di root ditolak dari akses HTTP.
5. `public/.htaccess` tetap menonaktifkan directory listing dan menetapkan `index.php` sebagai DirectoryIndex.
6. Ditambahkan header keamanan dasar jika modul `mod_headers` tersedia.
7. `public/install.php` hanya dapat diakses dari localhost (127.0.0.1 / ::1). Setelah instalasi selesai, file tersebut tetap disarankan untuk dihapus atau di-rename.

URL aplikasi:
http://localhost/sibaper/

URL tersebut akan diarahkan ke:
http://localhost/sibaper/public/
