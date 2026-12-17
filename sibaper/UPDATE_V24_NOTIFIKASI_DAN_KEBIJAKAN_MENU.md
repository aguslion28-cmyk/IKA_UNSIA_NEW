# SIBAPER V24 — Notifikasi Dibaca dan Kebijakan Tampilan Menu

## Pembaruan

1. Tanda jumlah notifikasi berkurang setelah panel notifikasi dibuka. Status baca disimpan berdasarkan akun dan OPD.
2. Notifikasi yang berstatus `MENUNGGU` tetap ditandai sebagai belum diverifikasi dan tetap dihitung pada tanda notifikasi sampai statusnya berubah.
3. Administrator OPD mendapat notifikasi transaksi barang masuk dan pengambilan ATK yang masih menunggu verifikasi, selain permintaan perubahan password.
4. Super Admin mendapat menu **Kebijakan Tampilan Menu** untuk mengatur menu sidebar berdasarkan peran pengguna. Pengaturan menu bersifat tampilan; pembatasan akses halaman di sisi server tetap berlaku.
5. Tabel `notification_reads` dan `menu_visibility_policies` dibuat otomatis saat koneksi database utama diinisialisasi.

## Cara menggunakan

1. Ekstrak ZIP pembaruan dan ganti berkas aplikasi sesuai prosedur instalasi SIBAPER yang digunakan.
2. Buka SIBAPER dan masuk sebagai Super Admin.
3. Pilih **Super Admin → Kebijakan Tampilan Menu**.
4. Pilih peran pengguna, aktif/nonaktifkan menu yang diinginkan, lalu tekan **Simpan Kebijakan**.
5. Buka Dashboard untuk melihat perilaku notifikasi. Notifikasi biasa ditandai dibaca saat panel dibuka; notifikasi yang masih menunggu verifikasi tetap terlihat sebagai belum diverifikasi.

## Catatan

Pembaruan tabel dilakukan otomatis oleh aplikasi pada database utama. Pastikan akun database MySQL memiliki izin `CREATE TABLE`. Pemeriksaan yang dilakukan pada paket ini meliputi lint sintaks PHP dan pengujian integritas arsip; pengujian alur langsung memerlukan database MySQL aplikasi.
