# SIBAPER V23 — Notifikasi dan Verifikasi Password Berjenjang

## Perubahan
- Pegawai melihat notifikasi aktivitas miliknya dan status permintaan perubahan password.
- Admin OPD melihat aktivitas barang masuk/pengambilan dari operator dan pegawai, serta permintaan ubah password yang perlu diverifikasi.
- Super Admin melihat permintaan ubah password dari Admin OPD.
- Operator/Pegawai mengajukan perubahan password kepada Admin OPD; Admin OPD mengajukan perubahan password kepada Super Admin.
- Password baru hanya aktif setelah persetujuan sesuai jenjang.

## Migrasi
Kolom `verifier_level` ditambahkan otomatis saat aplikasi menginisialisasi database utama. Cadangkan database sebelum pembaruan.

## Pengujian yang disarankan
Uji login semua role, notifikasi masing-masing role, permintaan password operator/pegawai, persetujuan/penolakan Admin OPD, dan permintaan password Admin OPD yang disetujui/ditolak Super Admin.
