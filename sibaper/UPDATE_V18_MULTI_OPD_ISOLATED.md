# SIBAPER V18 — Multi OPD Isolated Database

## Update 5 Oktober 2026

### Fitur Super Admin
- Menambahkan OPD baru dari menu **User / Manajemen OPD**.
- Setiap OPD otomatis memperoleh database MySQL terpisah dengan format `db_persediaan_atk_<kode_opd>`.
- Super Admin sekaligus dapat membuat akun **Administrator OPD**.
- Administrator OPD hanya dapat login ke database OPD miliknya.
- OPD baru tidak menyalin pengguna, transaksi, stok, pegawai, log, atau data operasional dari OPD lain.
- Database baru menggunakan struktur SIBAPER sebagai titik awal.
- Username Administrator harus unik di database OPD tersebut.
- Password Administrator minimal 8 karakter.
- Jika proses pembuatan OPD gagal, database tenant yang sudah sempat dibuat akan dibersihkan otomatis.
- Super Admin tetap dapat berpindah konteks OPD untuk monitoring melalui pemilih OPD.

### Catatan
Kategori dan bidang bawaan dari `database/schema.sql` tetap dibuat sebagai master awal. Data tersebut dapat disesuaikan Administrator OPD. Data transaksi dan pengguna tidak dibawa dari OPD lain.
