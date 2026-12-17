# SIBAPER V19 — Login Responsif dan Edit/Hapus OPD

## Perubahan
1. Tampilan login menyesuaikan layar desktop/laptop Windows, tablet, dan Android; input nyaman disentuh dan tidak terlalu kecil pada ponsel.
2. Super Admin dapat mengedit kode dan nama OPD. Nama dinas pada profil instansi tenant ikut disesuaikan.
3. Super Admin dapat menghapus registrasi OPD dari aplikasi. Untuk mencegah kehilangan data, database MySQL fisik tidak dihapus.
4. Super Admin dapat mengedit username/nama Administrator OPD dan mengganti password (kosongkan password jika tidak ingin menggantinya).
5. Super Admin dapat menghapus akun Administrator jika belum memiliki riwayat transaksi/audit. Jika sudah memiliki riwayat, sistem menolak penghapusan agar jejak audit tetap utuh; gunakan Nonaktifkan.
6. Tombol Edit/Hapus dilindungi pemeriksaan role Super Admin dan token CSRF yang sudah digunakan aplikasi.

## Pemasangan
1. Ekstrak ZIP.
2. Cadangkan folder aplikasi dan database terlebih dahulu.
3. Salin isi folder `sibaper` ke folder instalasi lama, timpa file ketika diminta. Jangan hapus folder `uploads` atau file konfigurasi lokal jika ada.
4. Buka aplikasi dan login sebagai Super Admin, lalu buka menu Manajemen OPD.
5. Uji login desktop dan Android serta fungsi edit/hapus OPD dan Administrator.

## Catatan penghapusan
- Hapus OPD menghapus entri OPD dari daftar aplikasi, bukan database MySQL-nya. Database tetap disimpan sebagai pengamanan data.
- Akun Administrator yang terhubung ke transaksi/log tidak dapat dihapus secara permanen; nonaktifkan akun tersebut.
