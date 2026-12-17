# SIBAPER V9 – Integrasi Pemohon & Grafik Pengambilan per Bidang

## Perubahan
1. **Pemohon terintegrasi dengan Master Data Pegawai**
   - Form Pengambilan ATK menggunakan pilihan pemohon dari tabel `pegawai`.
   - Nama, NIP/NIK, jabatan, dan bidang otomatis mengikuti data pegawai.
   - Server tetap melakukan validasi `pegawai_id`, sehingga manipulasi form tidak dapat melewati validasi.
   - Jika pemohon tidak ditemukan pada database pegawai, permohonan disimpan dengan status **DITOLAK** dan **stok tidak dikurangi**.
   - Data permohonan ditolak tetap dicatat untuk kebutuhan audit.
   - Data pengeluaran lama dihubungkan otomatis berdasarkan NIP/NIK apabila terdapat kecocokan pada master pegawai.

2. **Dashboard – Grafik Batang Siklus Pengambilan Barang per Bidang**
   - Menampilkan grafik batang jumlah transaksi pengambilan berdasarkan bidang.
   - Transaksi berstatus DITOLAK tidak dihitung.
   - Data berasal dari transaksi pengambilan pada tabel `pengeluaran`.

## Kompatibilitas
- Tetap menggunakan struktur PHP yang kompatibel dengan versi aplikasi sebelumnya.
- Database lama akan mencoba menambahkan kolom `pengeluaran.pegawai_id` secara otomatis melalui `config/database.php`.
- SQL manual tersedia pada `database/migration_v9_pemohon_bidang.sql`.
