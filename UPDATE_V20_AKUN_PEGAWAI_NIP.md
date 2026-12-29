# SIBAPER V20 - Akun Pegawai Berbasis NIP

## Perubahan
1. Pegawai yang tercatat di menu **Data Pegawai** dapat masuk memakai NIP/NIK terdaftar sebagai username dan NIP/NIK yang sama sebagai password awal.
2. Akun dengan role `User/Pegawai` dibuat otomatis saat pegawai pertama kali login. Akun ditautkan ke `pegawai.id`; pegawai tanpa NIP/NIK terdaftar tidak dapat menggunakan login pegawai.
3. Akun pegawai hanya melihat daftar pengambilan ATK yang terhubung dengan `pegawai_id` miliknya.
4. Pengecekan kepemilikan diterapkan juga pada akses edit dan cetak bukti transaksi agar tidak cukup hanya menebak ID transaksi.
5. Akun Administrator/Operator tetap memakai login normal dan tetap dapat melihat transaksi sesuai otoritas sebelumnya.
6. Migrasi otomatis menambahkan `users.pegawai_id` dan indeksnya pada setiap database OPD saat sistem diakses.

## Cara menggunakan
1. Masuk sebagai Administrator/Operator dan buka **Data Pegawai**.
2. Pastikan nama pegawai dan NIP/NIK terisi serta NIP/NIK unik.
3. Pilih OPD yang sesuai pada halaman login.
4. Pegawai memasukkan NIP/NIK pada kolom Username/NIP Pegawai dan NIP/NIK yang sama pada kolom Password.
5. Setelah login pertama berhasil, akun pegawai dibuat otomatis. Pengguna dapat melihat dan mengelola transaksi pengambilan yang terkait dengan NIP tersebut.

## Catatan keamanan
- NIP sebagai password adalah kredensial awal yang mudah ditebak. Untuk penggunaan produksi, sebaiknya sediakan fitur ganti password dan wajibkan pegawai mengganti password setelah login pertama.
- Jangan menghapus atau mengubah NIP pegawai tanpa meninjau akun dan riwayat transaksinya.
- Buat cadangan database sebelum menerapkan pembaruan.
