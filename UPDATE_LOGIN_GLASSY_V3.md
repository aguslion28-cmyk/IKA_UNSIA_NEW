# Update Login Glassy Form V3 — SIBAPER V18

## Perubahan
- Login page diubah ke gaya Glassmorphism/Glassy Login V3.
- Background memakai gambar dashboard dengan overlay gelap, gradient, dan efek cahaya.
- Login card menggunakan transparansi, blur/backdrop-filter, border highlight, dan shadow.
- Field OPD, username, password, tombol Masuk, dan pesan error disesuaikan dengan tema glassy.
- Responsive untuk desktop, tablet, dan mobile.
- Efek hover/focus dibuat ringan dan tersedia fallback `prefers-reduced-motion`.

## Keamanan & fungsi
Tidak mengubah proses autentikasi, CSRF, session, pemilihan OPD, atau fungsi Multi-OPD. Perubahan hanya pada markup visual login dan CSS yang di-scope ke `.login-page`.

## File utama
- `public/login.php`
- `public/assets/css/app.css`

## Instalasi
Ekstrak isi folder `sibaper` ke `D:\xampp\htdocs\sibaper` (sesuaikan lokasi XAMPP). Jika browser masih menampilkan desain lama, lakukan hard refresh (Ctrl+F5).
