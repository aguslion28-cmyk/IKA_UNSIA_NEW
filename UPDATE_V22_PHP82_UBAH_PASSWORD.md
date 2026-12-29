# UPDATE V22 — PHP 8.2 dan Ubah Password

## Perubahan
- Persyaratan runtime Composer diubah menjadi PHP 8.2 (`^8.2`).
- Menambahkan menu **Ubah Password** untuk akun Pegawai, Administrator, Operator, dan Super Admin.
- Form ubah password meminta password saat ini, memvalidasi konfirmasi, mensyaratkan minimal 8 karakter, serta menyimpan hash dengan `password_hash()` dan `PASSWORD_DEFAULT`.
- Akun Super Admin mengubah password pada database utama; akun lainnya mengubah password pada database OPD yang sedang digunakan.
- Login Pegawai memverifikasi hash password akun. NIP/NIK hanya dipakai sebagai password awal saat akun belum terbentuk; setelah password diubah, login menggunakan password baru.
- Perubahan password dicatat dalam log aktivitas.

## Cara menjalankan
1. Gunakan PHP 8.2 atau lebih baru dan MySQL/MariaDB yang kompatibel.
2. Pasang file aplikasi seperti instalasi sebelumnya dan pertahankan konfigurasi database pada `config/config.php`.
3. Login dengan akun masing-masing, lalu pilih menu **Ubah Password**.
4. Untuk akun Pegawai yang belum pernah memiliki akun aplikasi, password awal adalah NIP/NIK yang tercatat. Segera ubah setelah login pertama.

## Catatan
Perubahan ini tidak memerlukan migrasi tabel tambahan. Backup database sebelum memperbarui aplikasi produksi.
