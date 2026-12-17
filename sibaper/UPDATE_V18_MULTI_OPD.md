# SIBAPER V18 — Multi OPD

## Perubahan
1. Menambahkan role **Super Admin**.
2. Login memiliki pilihan OPD.
3. Database SIBAPER lama dipertahankan sebagai database OPD pertama.
4. Setiap OPD baru dibuat menggunakan database MySQL terpisah:
   `db_persediaan_atk_<kode_opd>`.
5. Super Admin dapat:
   - membuat OPD baru sekaligus database-nya;
   - membuat Administrator OPD;
   - menambah Administrator pada OPD yang sudah ada;
   - berpindah konteks OPD untuk memantau data.
6. Administrator/Operator/User hanya bekerja pada database OPD tempat akunnya berada.
7. Data transaksi, stok, pegawai, bidang, kategori, profil dan log antar-OPD tidak dicampur.
8. Data database lama tidak dihapus, tidak dipindahkan, dan tidak dikonversi ke struktur tenant baru.

## Akun awal
- Super Admin: `superadmin`
- Password awal: `SuperAdmin@12345`

**Segera ganti password setelah login.**

Akun lama `admin`, `operator`, dan `pegawai` tetap berada pada database OPD lama.

## Cara penggunaan
1. Impor/biarkan database SIBAPER lama seperti biasa.
2. Jalankan aplikasi.
3. Pada login pilih OPD.
4. Login Super Admin untuk membuat OPD baru.
5. Setelah OPD dibuat, database baru dan Administrator OPD dibuat otomatis.
6. Administrator OPD login dengan memilih OPD-nya.
7. Super Admin dapat mengganti OPD aktif dari menu **SUPER ADMIN**.

## Catatan
Implementasi ini menggunakan database MySQL terpisah per OPD, bukan sekadar filter `opd_id`. Ini memberikan isolasi data yang lebih kuat sekaligus mempertahankan kompatibilitas seluruh modul SIBAPER V17.

# UPDATE V18 — MULTI OPD

Tanggal: 5 Oktober 2026

- Super Admin ditambahkan.
- Login memiliki pilihan OPD.
- Database lama dipertahankan sebagai OPD pertama.
- OPD baru memakai database MySQL terpisah.
- Super Admin dapat membuat OPD dan Administrator OPD.
- Super Admin dapat berpindah OPD untuk monitoring.
- Administrator/Operator/User dibatasi pada database OPD masing-masing.
- Tidak ada penghapusan atau pemindahan transaksi database lama.
- Seluruh modul lama tetap memakai query yang sama melalui koneksi tenant.
