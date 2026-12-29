# SIBAPER V19 — Login Responsif dan Pengelolaan OPD

## Perubahan
1. Tampilan login menggunakan layout responsif untuk desktop Windows, tablet, dan Android.
2. Ukuran input dan tombol login dibuat nyaman untuk layar sentuh; layout menyesuaikan layar pendek dan area aman perangkat.
3. Super Admin dapat mengubah nama OPD pada halaman Manajemen OPD.
4. Super Admin dapat menonaktifkan/mengaktifkan OPD.
5. Tombol Hapus menggunakan penonaktifan aman, bukan menghapus database, sehingga transaksi, stok, akun, dan audit tetap terjaga.

## Catatan
- Kode OPD dan nama database tidak dapat diedit karena nama database tenant terkait dengan konfigurasi dan pemisahan data.
- Pastikan backup database master dan database tenant sebelum memasang pembaruan.
- Uji login Super Admin, login Administrator OPD, perubahan nama, nonaktif/aktif OPD, serta tampilan di browser desktop dan Android.
