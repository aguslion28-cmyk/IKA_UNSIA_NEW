# FIX 5 - Cetak Bukti Permohonan Pengambilan ATK

- Menambahkan tombol **Cetak Bukti** pada halaman Pengambilan/Pengeluaran ATK.
- Tombol hanya tampil untuk role **Administrator** dan **Operator/Pengelola Persediaan**.
- Menambahkan `public/cetak_pengeluaran.php` dengan pemeriksaan role di sisi server.
- Bukti menampilkan identitas pemohon, rincian barang, total kuantitas, petugas/verifikator, dan area tanda tangan.
- Dokumen A4 siap dicetak atau disimpan sebagai PDF melalui dialog print browser.
