# FIX2 - Perbaikan Logout dan Audit Log

Versi ini memperbaiki error:

`SQLSTATE[23000]: Integrity constraint violation: 1452`

## Perbaikan
1. `app/helpers.php`
   - Fungsi `audit()` sekarang memeriksa apakah `user_id` dari session masih ada di tabel `users`.
   - Jika session menunjuk ke user yang sudah tidak ada (misalnya setelah database di-reset/import ulang), `user_id` dicatat sebagai `NULL`, sesuai foreign key `ON DELETE SET NULL`.

2. `app/auth.php`
   - Proses logout tetap membersihkan session walaupun pencatatan audit mengalami masalah.

3. `database/seed.php`
   - Menghapus statement `$s` yang memiliki jumlah placeholder tidak sesuai dan tidak digunakan.

## Instalasi
1. Ekstrak folder `sibaper` ke:
   `C:\xampp\htdocs\`
2. Pastikan hasilnya:
   `C:\xampp\htdocs\sibaper\`
3. Jalankan Apache dan MySQL di XAMPP.
4. Jika database sudah ada, tidak perlu menjalankan ulang schema kecuali ingin instalasi baru.
5. Akses:
   `http://localhost/sibaper/public/`

Catatan: jika browser masih menyimpan session lama, logout/bersihkan cookie aplikasi atau tutup browser lalu login kembali.
