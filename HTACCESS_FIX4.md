# FIX4 - Pengamanan .htaccess

- Directory listing dinonaktifkan.
- Root aplikasi diarahkan ke `public/`.
- Folder `app`, `config`, `database`, dan `views` diblokir.
- File dokumentasi/konfigurasi sensitif diblokir.
- `public/install.php` hanya dapat diakses dari localhost.
- Header keamanan dasar ditambahkan.
- Defense-in-depth: masing-masing folder internal memiliki `.htaccess` yang menolak akses.
