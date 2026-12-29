# UPDATE V19 – Stok Menipis: Semua Item + Scroll Vertikal

Perubahan dashboard:
- Daftar **Stok Menipis** tidak lagi dibatasi hanya 10 item; seluruh data yang memenuhi kriteria stok menipis ditampilkan.
- Keterangan **jumlah stok + satuan** disejajarkan secara horizontal dengan nama barang dan ditempatkan konsisten di sisi kanan.
- Kode barang tetap berada di bawah nama barang.
- Panel memiliki **scroll vertikal** sehingga seluruh daftar dapat diakses ketika tinggi panel tidak cukup.
- Scroll horizontal tetap dinonaktifkan.
- Tinggi panel dibuat responsif: desktop 360px, tablet 340px, dan mobile maksimal 50vh.
- Tampilan tetap responsif untuk Windows 10/11, tablet, dan Android.

Validasi:
- `public/index.php` lulus `php -l` tanpa syntax error.
- `public/assets/css/app.css` diperbarui untuk layout grid, overflow vertikal, dan scrollbar panel.
