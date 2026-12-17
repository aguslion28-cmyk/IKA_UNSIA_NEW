# UPDATE V16 – Dashboard Chart & Background

1. Diagram **Siklus Pengambilan Barang per Bidang** dirapikan dan ukurannya disamakan dengan area diagram **Barang Masuk & Keluar**.
2. Diagram transaksi dan diagram per bidang sekarang menggunakan tinggi responsif yang konsisten: desktop 320px, tablet 300px, dan smartphone 280px.
3. Background dashboard menggunakan foto Kantor Bupati Penajam Paser Utara yang dikirim pengguna (`public/assets/images/dashboard-ppu.jfif`), dengan mode `cover`, responsif, dan posisi tengah pada desktop/tablet/mobile.
4. Overlay background dibuat lebih tipis agar foto asli tetap terlihat tajam dan tidak terlalu tertutup.
5. Service worker dinaikkan ke cache `sibaper-static-v13` agar perubahan CSS/JS dapat dimuat pada perangkat yang sebelumnya menyimpan cache.
6. Tidak ada perubahan database.
