# UPDATE V15 - Profil Instansi Otomatis pada Penanda Tangan Laporan

Perubahan:
- Halaman cetak Laporan Persediaan (`public/laporan.php`) tidak lagi menggunakan nama instansi dan penanda tangan hard-coded.
- Kop cetak mengambil `nama_pemda`, `nama_dinas`, dan `alamat` dari Profil Instansi.
- Penanda tangan bagian Mengetahui mengambil `kepala_dinas` dan `nip_kepala`.
- Penanda tangan Pengelola Persediaan mengambil `pengelola` dan `nip_pengelola`.
- Jika NIP kosong, baris NIP tidak ditampilkan.
- Laporan cetak Barang Masuk dan Pengambilan/Pengeluaran tetap menggunakan data Profil Instansi yang sama.

Cara penggunaan:
1. Buka Profil Instansi.
2. Isi/update data Kepala Dinas, NIP Kepala Dinas, Pengelola Persediaan, dan NIP Pengelola.
3. Simpan.
4. Cetak laporan; nama dan NIP penanda tangan akan otomatis mengikuti data profil terbaru.
