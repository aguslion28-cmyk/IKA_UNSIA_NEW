# SIBAPER V22 — PHP 8.2 dan Verifikasi Perubahan Password

## Perubahan
- Persyaratan runtime Composer diperbarui menjadi PHP 8.2.
- Menu **Ubah Password** tersedia untuk Pegawai, Administrator, Operator/Pengelola Persediaan, dan Super Admin.
- Pegawai, Administrator, dan Operator mengirim permintaan perubahan password dengan password lama, password baru minimal 8 karakter, dan konfirmasi.
- Password baru disimpan sebagai hash pada antrean permintaan dan baru diterapkan setelah disetujui Super Admin. Sampai saat itu password lama tetap berlaku.
- Super Admin dapat menyetujui atau menolak permintaan serta mengganti password akunnya sendiri dengan verifikasi password lama.
- Login akun Pegawai sekarang memverifikasi hash akun yang telah dibuat; password NIP hanya menjadi mekanisme login awal jika akun pengguna belum terbentuk.
- Tabel antrean verifikasi dibuat otomatis pada database utama saat aplikasi dijalankan.

## Penerapan
1. Cadangkan database dan folder aplikasi.
2. Ekstrak berkas aplikasi versi ini ke lokasi aplikasi.
3. Pastikan server menggunakan PHP 8.2 dan ekstensi PDO MySQL aktif.
4. Login seperti biasa. Tabel `password_change_requests` dibuat otomatis pada database utama.
5. Uji permintaan password dari akun Operator/Pegawai, lalu login Super Admin dan proses persetujuan/penolakan.

## Catatan keamanan
Password tidak dikirim melalui email dan disimpan dalam bentuk hash. Hanya Super Admin yang dapat memproses antrean verifikasi. Jangan gunakan password default Super Admin pada instalasi produksi; ubah melalui menu Ubah Password.
