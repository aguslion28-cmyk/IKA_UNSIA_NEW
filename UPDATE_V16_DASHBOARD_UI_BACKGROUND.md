# UPDATE V16 – Dashboard UI & Background

- Metric/Summary Cards dashboard dirapikan menggunakan CSS Grid agar semua kartu memiliki ukuran dan tinggi yang konsisten.
- Desktop menggunakan 4 kolom, layar menengah 3 kolom, tablet 2 kolom, dan smartphone 1 kolom.
- Label dan nilai metric dipotong secara aman (`ellipsis`) agar tidak merusak ukuran kartu pada layar sempit.
- Background dashboard menggunakan foto Kantor Bupati Penajam Paser Utara yang diberikan pengguna, dengan `background-size: cover`.
- Posisi background disesuaikan untuk desktop, tablet, dan smartphone; mobile menggunakan `background-attachment: scroll` agar lebih ringan dan stabil.
- Asset background menggunakan file asli 1196x896 tanpa kompresi ulang tambahan.
- Tidak ada perubahan database.
