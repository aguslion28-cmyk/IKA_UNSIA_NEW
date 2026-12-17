# Update V21 — Akun Pegawai dan Privasi Transaksi

1. Login pegawai memakai NIP yang harus cocok persis dengan `pegawai.nip_nik` pada database OPD yang dipilih.
2. Sistem membuat akun `User/Pegawai` saat login pertama; password awal adalah NIP. Pastikan pengguna mengganti password awal melalui mekanisme yang disediakan administrator sebelum penggunaan rutin.
3. Akun pegawai dibatasi pada dashboard, pengambilan miliknya, bukti transaksi miliknya, dan logout. Pembatasan akses dilakukan di server, bukan hanya menyembunyikan menu.
4. Data pengambilan difilter menggunakan `pegawai_id` dari sesi login. Pengguna tidak dapat mengganti ID pada URL/form untuk melihat transaksi pegawai lain.
5. Notifikasi menampilkan aktivitas pada `log_aktivitas` milik akun aktif.

## Cara uji
- Pastikan NIP pegawai tercatat dan unik di menu Data Pegawai.
- Pilih OPD yang benar, masukkan NIP sebagai username dan NIP sebagai password awal.
- Coba membuka `barang.php`, `users.php`, dan `laporan.php` sebagai pegawai; sistem harus menolak akses.
- Buat transaksi pengambilan lalu pastikan daftar hanya menampilkan transaksi pegawai yang login.
- Uji ID transaksi milik pegawai lain pada URL edit/cetak; sistem harus menolak akses.
- Masuk menggunakan akun administrator/operator untuk memastikan akses pengelolaan tetap berfungsi.
