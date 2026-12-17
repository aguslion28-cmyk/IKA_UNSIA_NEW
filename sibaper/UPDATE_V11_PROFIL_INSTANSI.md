# UPDATE V11 – Edit / Update Profil Instansi

Perubahan:
- Halaman Profil Instansi kini memiliki mode tampilan dan mode edit.
- Administrator mendapatkan tombol **Edit / Update Profil**.
- Form edit memiliki validasi server untuk Nama Pemerintah Daerah dan Nama Dinas.
- Tersedia tombol **Simpan Perubahan** dan **Batal**.
- Perubahan profil dicatat pada **Log Aktivitas** dengan data sebelum dan sesudah.
- User/Pegawai tetap tidak dapat mengakses halaman Profil Instansi.
- Jika tabel `profil_instansi` belum memiliki record id=1, halaman akan membuat record kosong secara aman.
