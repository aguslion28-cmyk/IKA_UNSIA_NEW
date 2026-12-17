# UPDATE V12 – Integrasi Profil Instansi pada Cetak Laporan

Perubahan:
- Seluruh dokumen cetak menggunakan data terbaru dari `profil_instansi`.
- Nama pemerintah daerah, nama dinas, dan alamat tampil pada kop laporan.
- Nama dan NIP Pengelola Persediaan serta Kepala Dinas digunakan pada bagian tanda tangan laporan.
- Pengambilan profil dipusatkan melalui helper `profil_instansi()` dan `profil_value()` agar konsisten.
- Bukti pengeluaran juga menggunakan kop instansi yang sama.
- Periode harian pada form cetak sekarang benar-benar mengikuti tanggal yang dipilih.

## Dokumen yang diperbarui
- `public/cetak_barang_masuk.php`
- `public/cetak_pengeluaran.php`
- `public/cetak_pengeluaran_bukti.php`
- `app/helpers.php`

Setelah memperbarui profil melalui menu **Profil Instansi**, cetak ulang laporan; data profil akan langsung digunakan tanpa perubahan manual pada file laporan.
