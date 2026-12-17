# FIX7 – Penyempurnaan Fungsi Cetak & Verifikator

1. Laporan Persediaan: total akumulasi tidak lagi memakai `tfoot`, sehingga total tidak berulang di setiap halaman cetak. Total ditempatkan setelah seluruh tabel dan hanya muncul pada halaman terakhir.
2. Laporan Persediaan: total stok awal, masuk, keluar, stok akhir, dan saldo dihitung dari seluruh data periode.
3. Barang Masuk: ditambahkan tombol Cetak Laporan dengan pilihan Harian, Bulanan, atau Tahunan.
4. Pengambilan/Pengeluaran: ditambahkan Cetak Laporan dengan pilihan Harian, Bulanan, atau Tahunan; cetak bukti transaksi individual tetap tersedia.
5. Halaman cetak Barang Masuk dan Pengambilan menggunakan format A4 landscape, header instansi, identitas verifikator, tabel, total akumulasi, dan area tanda tangan.
6. Akses fungsi cetak/report tersebut dibatasi server-side untuk Administrator dan Operator/Pengelola Persediaan.
7. Tombol Cetak pada halaman terkait hanya ditampilkan kepada Administrator dan Operator/Pengelola Persediaan.
8. Seluruh file PHP diuji dengan `php -l` tanpa error syntax.
